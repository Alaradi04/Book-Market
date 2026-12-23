# Marketplace database

MySQL 8.4, InnoDB, utf8mb4. IDs and matching foreign keys are unsigned BIGINT. Diagram types abbreviate lengths and enum definitions. See the [initial migration](../database/migrations/001_marketplace.sql) for exact types and [seed data](../database/seeders/001_categories.sql) for initial categories.

## WhatsApp contact storage

Run `.\database\run.cmd migrate` from PowerShell after backing up the database. The runner applies [002_whatsapp.sql](../database/migrations/002_whatsapp.sql) after the initial schema. Each table receives both columns in one ALTER. Repeating the migration skips completed pairs and preserves saved settings. Run `.\tests\run.cmd` for isolated verification.

Both numbers start as NULL. Store a plus sign and 2–15 digits with a nonzero first digit. This format check cannot confirm ownership or WhatsApp registration. Both flags default to false. The user flag controls sharing across all books. A listing must also opt in. A NULL listing number falls back to the profile number when both flags are on. Keep public queries independent of these fields. See the [contact rules](requirements.md#whatsapp-contact-extension).

## WhatsApp profile settings

The profile form submits PATCH /profile/whatsapp with a CSRF token. ProfileController uses the active member ID. ProfileService removes spaces and hyphens, prefixes eight local digits with +973 and accepts international input with a plus sign and 7–15 digits. Bahrain numbers require eight digits after +973. User updates only the two contact columns. A blank field removes the number and disables sharing. The profile reads the saved settings separately from the general user lookup.

Run `.\tests\run.cmd` to check redirects, CSRF, validation, consent and removal in isolation. This step does not verify number ownership or WhatsApp registration.

**Exercise** On a test account, save +1 202-555-0123 with sharing off. Reload My profile and compare the saved format. Clear the field, save and confirm the checkbox is off.

## Book contact choices

BookController loads controls for the seller only. BookService checks ownership and profile consent in the same transaction as the book and photo updates. The server uses ProfileService::whatsappNumber for both forms. The JavaScript hides the extra number field unless Custom is selected.

| Form choice | books.whatsapp_enabled | books.whatsapp_number |
| --- | --- | --- |
| Off (default) | 0 | NULL |
| Profile | 1 | NULL, follows the profile |
| Custom | 1 | Normalized number |

Turning profile sharing off pauses both enabled modes. Sellers can keep an existing choice or turn it off while paused. Changing to another enabled mode requires profile sharing. Edits without a mode preserve the existing choice. Run `.\tests\run.cmd` to check these transitions and administrator isolation.

**Exercise** In a test account, switch from Custom to Profile and reopen the form. Confirm the custom number has cleared. Then pause profile sharing and check the message on Edit book.

## Email verification storage

After backing up, run `.\database\run.cmd migrate` to apply [003_email_verifications.sql](../database/migrations/003_email_verifications.sql). Existing and new users start with a NULL verification date. This migration leaves login, activation and administrator roles unchanged. No email is sent.

Each record holds the email being verified and a code hash. MySQL computes pending as 1 for an open record and NULL for closed records. The unique key on user_id and pending allows multiple closed records and one open record. Deleting a user also deletes their verification history.

Pending alone does not mean valid. EmailVerificationService checks the address, expiration and failed attempts. Before resending, invalidate any open record, even an expired one. Use a transaction for replacement. On success, consume the code and set the user's verification timestamp together. Clear that timestamp when the address changes. The expiration index supports future cleanup.

**Exercise** Open email_verifications in phpMyAdmin and inspect the Indexes section. Which two columns prevent a second pending code for the same account?

## Entity relationships

```mermaid
erDiagram
 users ||--o{ email_verifications : requests
 users ||--o{ books : sells
 categories ||--o{ books : classifies
 books ||--|{ book_images : displays
 users ||--o{ favorites : saves
 books ||--o{ favorites : appears_in
 users {
  bigint id PK
  varchar name
  varchar email UK
  datetime email_verified_at
  boolean email_verification_required
  varchar password_hash
  enum role
  varchar profile_image
  varchar whatsapp_number
  boolean whatsapp_enabled
  boolean is_active
  datetime created_at
  datetime updated_at
 }
 email_verifications {
  bigint id PK
  bigint user_id FK
  varchar email
  varchar code_hash
  tinyint attempts
  datetime expires_at
  datetime consumed_at
  datetime invalidated_at
  datetime created_at
  tinyint pending
 }
 categories {
  bigint id PK
  varchar name UK
  varchar slug UK
  text description
  datetime created_at
  datetime updated_at
 }
 books {
  bigint id PK
  bigint seller_id FK
  bigint category_id FK
  varchar title
  varchar author
  varchar isbn
  text description
  decimal price
  enum condition
  varchar language
  varchar publisher
  smallint publication_year
  varchar whatsapp_number
  boolean whatsapp_enabled
  boolean is_sold
  datetime sold_at
  datetime created_at
  datetime updated_at
  datetime deleted_at
 }
 book_images {
  bigint id PK
  bigint book_id FK
  varchar image_path
  boolean is_primary
  int sort_order
  datetime created_at
 }
 favorites {
  bigint user_id PK, FK
  bigint book_id PK, FK
  datetime created_at
 }
```

## Integrity

- Users default to active and user. Only user and admin roles exist. Profile image is optional. Category description is optional. Restrict deletion of referenced sellers and categories.
- Each book is one physical copy. Store author text directly. Strip spaces and hyphens before ISBN-10 or ISBN-13 checksum validation. ISBN, description, publisher and unsigned publication year are optional. Require language and new or used condition. Quote the SQL identifier `condition`. Enforce nonnegative DECIMAL(10,3) and avoid floating-point arithmetic.
- Start available with null sold_at and deleted_at. Update is_sold and sold_at together. Public discovery requires an active seller, null deleted_at and false is_sold. Exclude deleted copies from inventory totals. Admin inventory includes inactive sellers, so availability counts describe inventory status, not public reach.
- Store relative paths only. Lock the parent book for update in a transaction before changing its gallery. Recheck ownership and final count, clear old primary then assign the selected photo, defaulting to the first on creation. Verify exactly one before commit. Database uniqueness alone cannot guarantee a minimum.
- Filesystem writes cannot roll back with SQL. Track newly written files, clean on confirmed rollback, and remove replaced files only after commit. On uncertain commit or crash, reconcile aged unreferenced files against the database after excluding in-progress writes. Retain files referenced by soft-deleted books.

## Implemented indexes

| Keys | Purpose |
|---|---|
| Single id primary keys on users, categories, books and book_images | Direct lookups, joins and row locking |
| Unique users(email), categories(name) and categories(slug) | Prevent duplicates and resolve login and category URLs |
| books(isbn) | Exact normalized lookup while allowing duplicates |
| books(seller_id, deleted_at, created_at, id) | Seller FK and chronological inventory |
| books(category_id, deleted_at, is_sold, created_at, id) | Category FK and available category pages |
| books(deleted_at, is_sold, created_at, id) | Global newest and oldest pages with stable ties |
| books(deleted_at, is_sold, price, id) | Price ranges and price sorting in either direction |
| book_images(book_id, sort_order, id) | Gallery order and book FK |
| Unique functional key on CASE WHEN is_primary THEN book_id ELSE NULL END | At most one primary per book while allowing multiple null keys |
| favorites primary (user_id, book_id) and secondary (book_id) | Prevent duplicate saves, support user lookup and reverse FK |

Target MySQL 8.0.16+ for enforced checks and functional keys. Validate plans with EXPLAIN before adding indexes. Avoid duplicate leading FK indexes. Ordinary B-trees do not accelerate leading-wildcard title or author searches. Measure before introducing full-text search.
