# Marketplace database

MySQL 8.4, InnoDB, utf8mb4. IDs and matching foreign keys are unsigned BIGINT. Diagram types abbreviate lengths and enum definitions. See the [initial migration](../database/migrations/001_marketplace.sql) for exact types and [seed data](../database/seeders/001_categories.sql) for initial categories.

```mermaid
erDiagram
 users ||--o{ books : sells
 categories ||--o{ books : classifies
 books ||--|{ book_images : displays
 users ||--o{ favorites : saves
 books ||--o{ favorites : appears_in
 users {
  bigint id PK
  varchar name
  varchar email UK
  varchar password_hash
  enum role
  varchar profile_image
  boolean is_active
  datetime created_at
  datetime updated_at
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
