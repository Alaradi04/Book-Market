# BookLoop

A marketplace for individual new and used books in Bahrain. Readers discover copies, save favorites and offer their own books. Sellers report availability. BookLoop handles neither money nor delivery.

Start with the [installation, backup and deployment guide](docs/release.md). Once running, [browse books](http://localhost:8080/books), [register](http://localhost:8080/register) or [sign in](http://localhost:8080/login). Contributors should read [AGENTS.md](AGENTS.md).

1. [Requirements, risks and MVP acceptance](docs/requirements.md)
2. [MVC architecture, workflows and proposed tree](docs/architecture.md)
3. [Database ERD and index rationale](docs/database.md)
4. [Routes and access rules](docs/routes.md)
5. [Implementation roadmap](docs/roadmap.md)
6. [Development guide](docs/development-guide.md)
7. [Interface review and proposed improvements](docs/interface-review.md)

## Phase 7 · Shared interface

Open the [homepage](http://localhost:8080/) for the new BookLoop layout. See the [Tailwind build guide](docs/development-guide.md#phase-7-shared-interface) after changing views or styles.

## Phase 8 · Book management

Sign in to [My books](http://localhost:8080/my-books) to manage inventory. The [inventory guide](docs/development-guide.md#phase-8-book-management) covers validation rules.

## Phase 9 · Book photos

[Publish a book](http://localhost:8080/my-books/create) with 1–5 JPEG, PNG or WebP photos. See the [photo guide](docs/development-guide.md#phase-9-book-photos) for setup, tests and recovery.

## Phase 10 · Public marketplace

[Browse books](http://localhost:8080/books) or [explore categories](http://localhost:8080/categories). Open a copy for photos, condition, price, seller display name and related books. [Marketplace checks](docs/development-guide.md#phase-10-public-marketplace) cover availability, privacy and paging. Signed-in members can contact participating sellers via WhatsApp.

## Phase 11 · Search and filters

Search by title, author or ISBN. Combine category, condition, language and inclusive BHD price bounds with date or price sorting. Try [books up to BHD 5, lowest price first](http://localhost:8080/books?max=5&sort=price_asc). Copy the URL to share the search. See the [search guide](docs/development-guide.md#phase-11-search-and-filters).

## Phase 12 · Member dashboard and profile

[My dashboard](http://localhost:8080/dashboard) shows your inventory totals and four latest copies. [My profile](http://localhost:8080/profile) lets you change your public name, private avatar, email and password. Sign in again after changing credentials. See the [member guide](docs/development-guide.md#phase-12-member-accounts).

## Phase 13 · Favorites

Sign in, select a heart on [Browse books](http://localhost:8080/books), then open [Favorites](http://localhost:8080/favorites). Sold copies stay labeled and removable. Deleted copies and books from inactive sellers are hidden. See the [favorites exercise and tests](docs/development-guide.md#phase-13-favorites).

## Phase 14 · Administration

Open [Administration](http://localhost:8080/admin/dashboard) from an administrator’s member dashboard. Manage [books](http://localhost:8080/admin/books), [users](http://localhost:8080/admin/users) and [categories](http://localhost:8080/admin/categories). See [first administrator setup](docs/development-guide.md#first-administrator) and [administration checks](docs/development-guide.md#phase-14-administration).

## Phase 15 · Automated testing

With Docker Desktop running and development dependencies installed, run the isolated suite from PowerShell.

```powershell
.\tests\run.cmd
```

See [PHPUnit setup and troubleshooting](docs/development-guide.md#phase-15-phpunit) for installation, unit-only checks and database isolation. The runner creates a fresh MySQL instance and temporary photo storage for each run.

## Phase 16 Security review

Rebuild with `docker compose up -d --build app` after loading the environment file. Sign in again after the rebuild. See the [security review](docs/security.md) for session limits, storage permissions and verification steps.

## Email verification

Mailpit remains the default. Use the [Gmail setup](docs/smtp.md#gmail) or [custom SMTP guide](docs/smtp.md#configure-a-provider) to check provider login before switching to real delivery.

[Migration 003](docs/database.md#email-verification-storage) stores verification status and code history. [Local email delivery](docs/development-guide.md#local-email-delivery) uses PHPMailer and a [Mailpit inbox](http://localhost:8025/). Run `.\database\run.cmd migrate` to apply [migration 004](database/migrations/004_registration_verification.sql). New registrations go to [email verification](docs/development-guide.md#email-verification-service). In development, read the code in Mailpit. Existing accounts retain access.

## WhatsApp profile settings

Apply [migration 002](docs/database.md#whatsapp-contact-storage) before using [My profile](http://localhost:8080/profile#whatsapp). Enter eight local digits for Bahrain or a number with an international prefix. Sharing starts off. Uncheck the box and save to keep a private number, or clear the field and save to remove it.

In [Add a book](http://localhost:8080/my-books/create) or Edit book, choose Off, your profile number or a separate number. Enable sharing in My profile before opting in. Signed-in members see the selected number and **Contact via WhatsApp** on available book details. The button opens an editable draft. Set `APP_URL` to the public site origin before deployment. The default `http://localhost:8080` link works only on the development machine.

## Technology stack

Native PHP 8.3+, Composer PSR-4, Apache, MySQL 8.x through PDO, PHP sessions, server-rendered HTML5, locally compiled Tailwind CSS and vanilla JavaScript. Development uses Git, Docker Compose, phpMyAdmin and PHPUnit.

Serve only public/ and protect secrets and uploads. Private messaging remains outside the MVP.
