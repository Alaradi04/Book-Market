# Development guide

For routine regression testing use the [Phase 15 runner](#phase-15-phpunit). Earlier phase-specific scripts document how individual checks were introduced.

## Phase 1 review

The workspace began empty without Git metadata or dependencies. Read README.md and preview Mermaid diagrams. Trace a seller marking a copy sold from the route through the service to the database and back to the visible pages. Compare the result with the MVP checklist.

Run these read-only checks in PowerShell from the project root.

```powershell
Get-ChildItem -Recurse -File
Select-String -Path docs/*.md -Pattern '^```mermaid'
```

Exercise — Write down what a guest, the owner and a member who saved a copy should see after it sells. Repeat after the seller is deactivated.

## Phase 2 project initialization

Use PHP 8.3+ and Composer 2. Run from the repository root in PowerShell.

```powershell
git status --short --branch
git check-ignore .env vendor/autoload.php storage/uploads/books/example.jpg
composer validate --strict
composer dump-autoload --optimize --strict-psr
php -r "require 'vendor/autoload.php'; echo BookLoop\Core\Application::NAME, PHP_EOL;"
```

Expect BookLoop. Composer strips the BookLoop namespace prefix, maps it to app/ and converts the remaining namespace separators to directories. Core\Application therefore loads from app/Core/Application.php. The class holds the shared brand name. Generated vendor files stay local. Add the other proposed directories when they have real contents.

Git ignores local files during tracking. Docker uses a separate ignore file when preparing build context. Neither protects files from the host web server.

Exercise — Predict the path for BookLoop\Models\Book using the same mapping.

## Before setup

The workspace sits under XAMPP htdocs. Host Apache could expose private files independently of Docker. The root .htaccess denies access when Apache honors overrides. Keep secrets outside htdocs. Verify host requests cannot retrieve private files. Only public/ should be served.

Planned prerequisites are Git, Docker with Compose, Node.js and npm for local Tailwind builds. PHP and Composer will run inside the app container. Keep real environment files out of Git and build contexts. Use a limited application database account and separate migration credentials.

An image packages runtime software. A container is a running instance of an image. A bind mount exposes local source edits to the app. Named volumes preserve MySQL data and uploads independently of containers. The Compose network lets PHP and phpMyAdmin reach db on port 3306 without publishing MySQL. Bind app and phpMyAdmin to loopback ports 8080 and 8081 respectively.

## Local email delivery

For real inbox delivery, use the [SMTP configuration and test guide](smtp.md). The following checks use local capture only.

BookLoop uses [PHPMailer](https://github.com/PHPMailer/PHPMailer) to create a plain-text UTF-8 message and send it to mailpit on port 1025 inside Docker. [Mailpit](https://mailpit.axllent.org/docs/install/docker/) captures the message locally. The inbox listens on the host loopback address at port 8025. No email provider or password is needed.

For an existing checkout, use PowerShell from the repository root. The temporary Composer container writes the locked packages to vendor. The running app can then read them.

```powershell
$env:COMPOSE_ENV_FILES = Join-Path $HOME 'bookloop.env'
docker compose up -d --wait app mailpit
docker run --rm -v "${PWD}:/work" -w /work $(docker compose images -q app) composer install --no-interaction
docker compose exec -T app php tests/mail.php
```

The CLI test sends a sample to reader@example.test and checks Mailpit for the unique subject, sender, recipient and bilingual body. It runs separately from PHPUnit. If delivery fails, check `docker compose ps` and `docker compose logs --tail 20 mailpit`. Mailpit has no persistent volume. Keep the local inbox private and use synthetic data.

**Exercise** Open [Mailpit](http://localhost:8025/), run the last command again and match the subject in PowerShell to the newest message. Check that the Arabic greeting is readable.

## Phase 3 Docker environment

Start Docker Desktop in Linux container mode. Use PowerShell from the repository root. Keep the populated environment file outside the bind mount so Apache cannot read the root password. The following creates it once with two random passwords. Keep this file for subsequent starts. MySQL initialization only runs on a fresh volume and editing the file later does not rotate database passwords.

```powershell
$env:COMPOSE_ENV_FILES = Join-Path $HOME 'bookloop.env'
if (!(Test-Path -LiteralPath $env:COMPOSE_ENV_FILES)) {
    $rng = [Security.Cryptography.RandomNumberGenerator]::Create()
    $lines = foreach ($key in 'DB_PASSWORD','DB_ROOT_PASSWORD') {
        $bytes = New-Object byte[] 32
        $rng.GetBytes($bytes)
        "$key=$([Convert]::ToBase64String($bytes))"
    }
    $rng.Dispose()
    $lines | Set-Content -Encoding ascii -LiteralPath $env:COMPOSE_ENV_FILES
}
docker info --format '{{.ServerVersion}}'
docker compose config --quiet
docker compose build
docker compose up -d --wait
docker compose ps
docker compose exec app apachectl -t
docker compose exec app php -m
docker compose exec app composer validate --strict
docker run --rm -v "${PWD}:/work" -w /work $(docker compose images -q app) composer install --no-interaction
docker compose exec app php -r "require 'vendor/autoload.php'; echo BookLoop\Core\Application::NAME, PHP_EOL;"
curl.exe -i http://localhost:8080/health
curl.exe -i http://localhost:8080/composer.json
curl.exe -i http://localhost:8080/.env
curl.exe -I http://localhost:8081/
```

Repeat the COMPOSE_ENV_FILES assignment in each new shell. Alternatively use docker compose --env-file "$HOME/bookloop.env" before each subcommand. If docker info fails, resolve Docker Desktop engine startup first. Avoid sharing expanded Compose configuration or credentials.

Expect PHP 8.3 with gd, mbstring, fileinfo and pdo_mysql. Apache rewrites /health to public/index.php. PHP connects to db using PDO and runs SELECT 1. Expect HTTP 200 with a readiness message, or 503 if MySQL is unavailable. Private paths should return 403 or 404. Check the XAMPP host separately. Visit http://localhost:8081 for phpMyAdmin and use bookloop with DB_PASSWORD from the private file. The account can read and change rows on bookloop only. The local MySQL root account stays in the database container. No application tables exist yet.

To follow logs, use Ctrl+C to stop following. The down command preserves named volumes. Avoid the volumes removal flag.

```powershell
docker compose logs -f
docker compose down
```

### Phase 3 verification

Docker Desktop recovered after a restart. The local build ran PHP 8.3.38 with all four required extensions and loaded the Composer class. Apache passed its syntax check. The health endpoint and phpMyAdmin returned 200. Requests for /.env, /.git/config and /composer.json on port 8080 returned 404. This checks Docker Apache only.

Recreating the containers preserved the MySQL server UUID, application grants and a temporary file created as www-data. The probe file was removed. The bookloop account had SELECT, INSERT, UPDATE and DELETE on the empty bookloop database. Phase 4 will need separate migration privileges.

Exercise — Compare the upload and database volume names in docker compose config --volumes with the mounts in compose.yaml. Explain why rebuilding PHP should preserve both.

## Phase 4 database

With Docker running, execute these commands from the project root in Windows PowerShell. The runner defaults to the private bookloop.env in your home directory. It pipes SQL to the MySQL client inside db. The local root account handles schema changes. PHP retains its limited application account.

```powershell
.\database\run.cmd migrate test
.\database\run.cmd seed test
.\database\run.cmd check test
```

The test target creates bookloop_test. Use a dedicated baseline with only the seeded categories. Checks run in a temporary stored procedure and roll back fixture rows. Auto-increment counters may advance. The runner rejects check without test.

For a fresh development database, run these commands once.

```powershell
.\database\run.cmd migrate
.\database\run.cmd seed
```

Migration 001 creates parent tables before dependent tables. MySQL commits DDL statements individually. Repeating this initial migration skips existing tables and cannot repair schema drift. Add a new numbered migration and update the runner for future changes. There is no migration history table. The seeder skips existing names or slugs. Run one operator at a time.

On MySQL 8.4.13 the isolated migration and seed each ran twice. The checks accepted duplicate ISBNs and titles, zero price, multiple secondary photos and valid sold and relisted states. They rejected duplicate favorites and emails, a second primary photo, a negative price, inconsistent sale state, a missing category reference and deletion of a referenced category. EXPLAIN selected recent_feed and price_feed on two fixture rows. This verifies query plans on small data only. Development has five InnoDB tables and 13 seeded categories.

Exercise — Open phpMyAdmin, select bookloop and run the read-only query below. Predict which columns enforce uniqueness before checking the Structure tab.

```sql
SELECT name, slug FROM categories ORDER BY name;
```

## Phase 5 HTTP infrastructure

Apache forwards requests to public/index.php. Composer loads the core classes. Request separates the path from query parameters. Session starts for browser pages. The router matches routes/web.php in registration order, checks the effective method and validates CSRF for writes. The handler receives the request followed by captured path values in order. HomeController returns a rendered view or queries MySQL via Database::connect(). Response sends status, headers and body.

Use trusted template names, local redirect destinations and escaped values. A flash notice survives until Session::pull reads it once. Wrap protected routes with Access::member.

From PowerShell with the containers running, run the following. Generate the autoloader before the first HTTP request on a fresh checkout.

```powershell
$env:COMPOSE_ENV_FILES = Join-Path $HOME 'bookloop.env'
docker run --rm -v "${PWD}:/work" -w /work $(docker compose images -q app) composer dump-autoload -o --strict-psr
docker compose exec -T app php tests/core.php
curl.exe -i http://localhost:8080/
curl.exe -i http://localhost:8080/health
curl.exe -i http://localhost:8080/missing
curl.exe -i -X POST http://localhost:8080/health
```

Expect twelve PASS lines and one intentional RuntimeException log from the 500 test. The four HTTP statuses should be 200, 200, 404 and 405. Test handlers exist only in the CLI script. No database records are written.

Exercise — Change the slug in the CLI test to contain an underscore. Predict the response using the pattern in Router, then restore the original test.

## Phase 6 authentication

Registration creates a regular account and redirects to login. AuthController accepts explicit fields. AuthService validates credentials and User runs prepared queries. Passwords require 12 characters minimum and 72 bytes maximum to avoid bcrypt truncation. Never enter a real personal password in local development.

The router checks CSRF before Access middleware. Login rotates the session ID and saves the user ID and a fingerprint of the stored email and password hash. Access reloads the active account and role on protected requests. Logout clears session data, invalidates the previous ID and starts a fresh anonymous session. The member dashboard now loads seller inventory.

LoginLimit locks a private file in container temporary storage. Each five-minute window allows five attempts per normalized email and IP pair and fifty per IP, including successes. Shared networks may share limits. CLI and web counters are separate. Container replacement clears counters. Revisit shared storage before scaling beyond one app container.

### First administrator

Register an account you control. Verify the account ID and email in phpMyAdmin and confirm ownership independently. Registration does not verify email. Run the following interactively from PowerShell and enter both values when prompted. This command changes privileges and refuses further promotions once an administrator exists.

```powershell
$env:COMPOSE_ENV_FILES = Join-Path $HOME 'bookloop.env'
docker compose exec app php database/first-admin.php
```

### Repeat the isolated checks

Prepare bookloop_test using Phase 4 first. This PowerShell block creates a temporary MySQL account with write access to test users and read access to test books and images. Run one copy at a time. The suite uses a random fixture and removes it afterward.

```powershell
$env:COMPOSE_ENV_FILES="$HOME/bookloop.env"
function Invoke-AuthSql([string]$sql){$sql | docker compose exec -T db sh -c 'MYSQL_PWD=$MYSQL_ROOT_PASSWORD mysql -uroot'; if($LASTEXITCODE){throw 'Test account setup failed'}}
$pw=[guid]::NewGuid().ToString('N')
Invoke-AuthSql "CREATE USER 'bookloop_auth_test'@'%' IDENTIFIED BY '$pw';"
try {
Invoke-AuthSql "GRANT SELECT, INSERT, UPDATE, DELETE ON bookloop_test.users TO 'bookloop_auth_test'@'%'; GRANT SELECT ON bookloop_test.categories TO 'bookloop_auth_test'@'%'; GRANT SELECT ON bookloop_test.books TO 'bookloop_auth_test'@'%'; GRANT SELECT ON bookloop_test.book_images TO 'bookloop_auth_test'@'%';"
docker compose exec -T -e DB_DATABASE=bookloop_test -e DB_USER=bookloop_auth_test -e DB_PASSWORD=$pw app php tests/auth.php
if($LASTEXITCODE){throw 'Authentication test failed'}
} finally {Invoke-AuthSql "DROP USER 'bookloop_auth_test'@'%';"}
docker compose exec -T app php tests/core.php
```

Expect 28 authentication passes and 12 core passes. Exercise — Sign in as a regular member and open /admin/dashboard. Trace the 403 through routes/web.php and app/Middleware/Access.php.

## Phase 7 shared interface

Response::view renders a trusted PHP template into a buffer. Each page sets $title and escapes user values with $escape. layouts/site.php wraps the resulting HTML with navigation, skip link and footer. Signed-in navigation includes the CSRF-protected logout form. Authentication pages reuse components/field.php for labels, hints and errors. Password toggles use deferred vanilla JavaScript.

Tailwind scans app/Views for complete class names. Edit resources/css/app.css and the PHP templates. Rebuild public/assets/css/app.css after changes. Keep the compiled CSS and package-lock.json with the source. The browser needs no CDN or Node service.

Run from the project root in PowerShell. Use npm ci on a fresh checkout or after lockfile changes. These commands use a temporary Node container.

```powershell
docker run --rm -v "${PWD}:/work" -w /work node:22-bookworm-slim npm ci
docker run --rm -v "${PWD}:/work" -w /work node:22-bookworm-slim npm run build
```

With a local Node 22 installation, npm ci and npm run build also work. Use npm run watch for continuous development. Avoid sharing node_modules between Windows and Linux because the CLI uses platform-specific binaries.

The build and all 28 core and authentication checks passed. Edge previews covered a 1200px homepage, a 350px homepage and 390px registration. Exercise — Tab through registration, reveal a sample password with the keyboard, then disable JavaScript and check that the password fields remain usable.

## Phase 8 book management

Sign in and open /my-books. The inventory shows 12 copies per page. Creation and editing share a form. The Phase 8 suite uses fixture paths. Real multipart uploads are tested separately in Phase 9.

Access middleware checks the session. BookController loads categories and delegates writes to BookService. The service locks the active account and target copy, verifies ownership or admin access, then calls Book for SQL. Category locks keep a selection valid through commit. Failed operations roll back. Successful changes redirect with a flash message. Deletion requires confirmation and sets deleted_at.

Use decimal BHD strings with up to seven whole digits and three fractional digits. Years range from 1 through the current year. ISBN input loses spaces and hyphens before checksum verification. The form allows multiple physical copies with the same ISBN.

Run this PowerShell block from the project root after the Phase 4 test migration and seed. It grants a temporary test user access to bookloop_test only and removes it afterward.

```powershell
$env:COMPOSE_ENV_FILES="$HOME/bookloop.env"
function Invoke-AuthSql([string]$sql){$sql | docker compose exec -T db sh -c 'MYSQL_PWD=$MYSQL_ROOT_PASSWORD mysql -uroot'; if($LASTEXITCODE){throw 'Test account setup failed'}}
$pw=[guid]::NewGuid().ToString('N')
Invoke-AuthSql "CREATE USER 'bookloop_books_test'@'%' IDENTIFIED BY '$pw';"
try {
Invoke-AuthSql "GRANT SELECT, INSERT, UPDATE, DELETE ON bookloop_test.* TO 'bookloop_books_test'@'%';"
docker compose exec -T -e DB_DATABASE=bookloop_test -e DB_USER=bookloop_books_test -e DB_PASSWORD=$pw app php tests/books.php
if($LASTEXITCODE){throw 'Book test failed'}
} finally {Invoke-AuthSql "DROP USER 'bookloop_books_test'@'%';"}
```

Expect 31 passes. The tests dispatch requests through the router and use the service directly for creation. Exercise — Change the last digit of the ISBN-13 fixture, predict which check will fail and restore it after testing.

## Phase 9 book photos

Rebuild the app after changing docker/uploads.ini. A rebuild can sign you out. The PHP limit is 5 MiB per file and 30 MiB per request.

```powershell
$env:COMPOSE_ENV_FILES = Join-Path $HOME 'bookloop.env'
docker compose up -d --build --no-deps app
docker compose exec -T -u www-data app php database/photo-cleanup.php
```

The last command is a dry run. Check the database and volume match before using --apply. It considers only generated WebP names older than 24 hours with no matching image row. Soft-deleted copies keep their files. Back up database and uploads together.

BookController passes PHP uploads to ImageService. It checks the upload source, size, MIME, dimensions and successful GD decoding. The cap is 16 million pixels and 16,000 pixels per side. Re-encoding on a fresh canvas strips metadata and limits the longest side to 2,000 pixels. Animated images and EXIF orientation are not preserved. Files stay in storage/uploads/books on the Docker volume. Only their random filenames enter MySQL.

BookService locks the account and parent copy. BookImage checks the final gallery, scopes removals to that book and sets exactly one cover. Failed validation removes staged files. Detached files are removed after commit. An uncertain commit preserves files for reconciliation. Reselect uploads after validation errors.

Run these PowerShell commands after the Phase 4 test setup. The HTTP suite uses a disposable container with a read-only source mount and temporary upload storage. It runs an internal PHP server and sends multipart requests. No development listings are created.

```powershell
$env:COMPOSE_ENV_FILES="$HOME/bookloop.env"
function Invoke-AuthSql([string]$sql){$sql | docker compose exec -T db sh -c 'MYSQL_PWD=$MYSQL_ROOT_PASSWORD mysql -uroot'; if($LASTEXITCODE){throw 'Test account setup failed'}}
$pw=[guid]::NewGuid().ToString('N')
Invoke-AuthSql "CREATE USER 'bookloop_books_test'@'%' IDENTIFIED BY '$pw';"
try {
Invoke-AuthSql "GRANT SELECT, INSERT, UPDATE, DELETE ON bookloop_test.* TO 'bookloop_books_test'@'%';"
docker compose exec -T -e DB_DATABASE=bookloop_test -e DB_USER=bookloop_books_test -e DB_PASSWORD=$pw app php tests/books.php
if($LASTEXITCODE){throw 'Book test failed'}
$image=docker compose images -q app | Select-Object -First 1
$network=docker inspect -f '{{range $name, $net := .NetworkSettings.Networks}}{{$name}}{{end}}' (docker compose ps -q app)
docker run --rm --user www-data --network $network -v "${PWD}:/var/www/html:ro" --tmpfs /var/www/html/storage/uploads:mode=1777 -e DB_HOST=db -e DB_DATABASE=bookloop_test -e DB_USER=bookloop_books_test -e DB_PASSWORD=$pw $image php tests/images.php
if($LASTEXITCODE){throw 'Image test failed'}
} finally {Invoke-AuthSql "DROP USER 'bookloop_books_test'@'%';"}
```

Expect 31 inventory and 27 image checks. Exercise — Select two photos, choose the second cover, then replace it in Edit. Check which photo appears on My Books and why the old ID no longer resolves.

## Phase 10 public marketplace

HomeController requests up to four recent, new and used copies each. The six featured categories are ranked by available inventory with alphabetical ties. Empty condition sections are hidden. MarketplaceController serves the directory, category pages, browse grid and details. Book::available filters inactive sellers, soft deletions and sold copies. Book::detail shares the visibility rules but allows sold copies via direct link. Related items exclude the current copy and use the same category.

The shared card grid renders the primary image only. Detail loads every photo with the cover first. Thumbnail links work without JavaScript and site.js updates the main image in place when enabled. Only the seller display name is shown. Messaging is deferred.

Run after the test setup in Phase 4. The script removes its generated fixtures.

```powershell
$env:COMPOSE_ENV_FILES="$HOME/bookloop.env"
function Invoke-AuthSql([string]$sql){$sql | docker compose exec -T db sh -c 'MYSQL_PWD=$MYSQL_ROOT_PASSWORD mysql -uroot'; if($LASTEXITCODE){throw 'Test account setup failed'}}
$pw=[guid]::NewGuid().ToString('N')
Invoke-AuthSql "CREATE USER 'bookloop_books_test'@'%' IDENTIFIED BY '$pw';"
try {
Invoke-AuthSql "GRANT SELECT, INSERT, UPDATE, DELETE ON bookloop_test.* TO 'bookloop_books_test'@'%';"
docker compose exec -T -e DB_DATABASE=bookloop_test -e DB_USER=bookloop_books_test -e DB_PASSWORD=$pw app php tests/marketplace.php
if($LASTEXITCODE){throw 'Book test failed'}
} finally {Invoke-AuthSql "DROP USER 'bookloop_books_test'@'%';"}
curl.exe -i http://localhost:8080/books
curl.exe -i http://localhost:8080/categories/science
```

The initial suite contained 25 marketplace checks. Exercise — Open a book in two tabs. Mark your own copy sold from My Books and refresh the public listing and direct detail URL. Compare the two queries in Book.php, then restore availability.

## Phase 11 search and filters

The homepage and browse page share components/search.php. The browse form submits every selection by GET to /books, resetting the page. MarketplaceController validates the query and compares BHD bounds in integer fils. Book::available binds the search text, category, condition, language and decimal prices. Only fixed ORDER BY clauses are allowed. The final ID tie-breaker stabilizes pages. Pagination carries the validated parameters forward.

LOCATE matches literal title and author substrings under the database collation. It may scan many rows on large inventories. ISBN matching removes spaces and hyphens and compares the complete value. The language menu reflects available inventory. Prices include both endpoints.

Rebuild Tailwind using the Phase 7 commands and rerun the Phase 10 test block. Expect 42 marketplace checks, including duplicate Arabic titles, normalized ISBNs, exact price boundaries and all four sort orders.

```powershell
curl.exe -i "http://localhost:8080/books?min=1&max=5&sort=price_asc"
curl.exe -i "http://localhost:8080/books?min=5&max=1"
```

Exercise — Compare the 200 and 422 responses. Set both bounds equal to one listed price, then increase the minimum by one fils and clear the maximum. Observe which copies disappear.

## Phase 12 member accounts

DashboardController reads seller-specific totals and the four latest non-deleted copies. Each count links to its inventory filter. Sold counts are seller-reported. The account sidebar links to Profile and Favorites and shows Administration only for admins. Messaging remains unavailable.

ProfileController accepts allowlisted fields. ProfileService locks the active account, checks the session fingerprint and verifies the current password before changing email or password. Both changes sign out the current browser. Other sessions are rejected on their next protected request. Sessions created before Phase 12 must sign in again. Email ownership verification remains a later enhancement.

Profile images use the same decoding and metadata removal as books with a 512-pixel long edge. Random WebP files live under storage/uploads/profiles. On replacement the previous file is removed after commit. The existing photo cleanup command covers books only.

Run the Phase 7 build and the Phase 6, 9 and 10 test blocks. Expect 28 authentication, 12 core, 31 inventory, 27 image and 42 marketplace checks. The image tests use temporary storage. Exercise — Compare the Available count with My Books filtered to available copies. Trace the seller ID from Access through DashboardController to Book::totals.

## Phase 13 favorites

Use the heart on any listing or the button on its detail page. The shared component submits a CSRF-protected form. FavoriteController uses the active session account. Favorite::savedIds batches the hearts for each page. The existing composite primary key prevents duplicate saves without changing the original timestamp. Saved copies sort by save time and then book ID, both descending. Deactivation hides entries without removing them. Sold copies can still be saved or removed.

Run after the Phase 4 test setup and Phase 7 CSS build. Expect 20 checks using isolated accounts and copies.

```powershell
$env:COMPOSE_ENV_FILES="$HOME/bookloop.env"
function Invoke-AuthSql([string]$sql){$sql | docker compose exec -T db sh -c 'MYSQL_PWD=$MYSQL_ROOT_PASSWORD mysql -uroot'; if($LASTEXITCODE){throw 'Test account setup failed'}}
$pw=[guid]::NewGuid().ToString('N')
Invoke-AuthSql "CREATE USER 'bookloop_books_test'@'%' IDENTIFIED BY '$pw';"
try {
Invoke-AuthSql "GRANT SELECT, INSERT, UPDATE, DELETE ON bookloop_test.* TO 'bookloop_books_test'@'%';"
docker compose exec -T -e DB_DATABASE=bookloop_test -e DB_USER=bookloop_books_test -e DB_PASSWORD=$pw app php tests/favorites.php
if($LASTEXITCODE){throw 'Favorites test failed'}
} finally {Invoke-AuthSql "DROP USER 'bookloop_books_test'@'%';"}
```

Exercise — Save a copy, reload its detail page, then remove it from Favorites. Compare the two requests in the browser Network panel. Find the hidden _method field that signals removal.

## Phase 14 administration

Sign in as an administrator and open /admin/dashboard. The admin sidebar links to books, users and categories. The dashboard counts all registered accounts including admins. Inventory counts include inactive sellers and exclude soft deletions. Reported sales are unverified. Recent lists show up to five entries. User and book searches show 12 per page.

The route helper wraps every admin handler with Access::member in admin mode. AdminController coordinates management queries in Admin and Category. BookController reuses BookService and the existing upload flow. Creating a book always assigns it to the signed-in account. Editing another seller’s book preserves ownership.

Activation changes lock active administrator rows in ID order and recheck the caller before updating the target. Self-deactivation and loss of the final active admin are forbidden. No role change endpoint exists. Category slugs use lowercase ASCII letters, numbers and single hyphens. Assigned counts include retained copies. The foreign key blocks deletion even if an assignment arrives after the form loaded.

Run the Phase 7 build and the following block after preparing bookloop_test. Run one test suite at a time because the temporary account names are reused. The two-process test checks competing administrator requests.

```powershell
$env:COMPOSE_ENV_FILES="$HOME/bookloop.env"
function Invoke-AuthSql([string]$sql){$sql | docker compose exec -T db sh -c 'MYSQL_PWD=$MYSQL_ROOT_PASSWORD mysql -uroot'; if($LASTEXITCODE){throw 'Test account setup failed'}}
$pw=[guid]::NewGuid().ToString('N')
Invoke-AuthSql "CREATE USER 'bookloop_books_test'@'%' IDENTIFIED BY '$pw';"
try {
Invoke-AuthSql "GRANT SELECT, INSERT, UPDATE, DELETE ON bookloop_test.* TO 'bookloop_books_test'@'%';"
docker compose exec -T -e DB_DATABASE=bookloop_test -e DB_USER=bookloop_books_test -e DB_PASSWORD=$pw app php tests/admin.php
if($LASTEXITCODE){throw 'Admin test failed'}
} finally {Invoke-AuthSql "DROP USER 'bookloop_books_test'@'%';"}
```

Expect 38 admin checks. The Phase 9 suite also verifies publishing as an admin. Exercise — Compare the category assignment count with the public available count for the same category. Identify how the two queries handle sold, hidden and deleted copies.

## Phase 15 PHPUnit

Docker Desktop must be running in Linux container mode. On a fresh checkout, configure the private environment file and start the development stack as in Phase 3. Install the locked dependencies with development packages enabled. Use PowerShell from the repository root.

```powershell
$env:COMPOSE_ENV_FILES = Join-Path $HOME 'bookloop.env'
docker run --rm -v "${PWD}:/work" -w /work $(docker compose images -q app) composer install
docker compose exec -T app composer validate --strict
docker compose exec -T app php vendor/bin/phpunit --testsuite Unit
.\tests\run.cmd
```

After installation, the last command runs both suites independently of the development stack. If Composer was installed without development dependencies, repeat composer install first. Run only the Unit suite directly in the app container. The feature guard deliberately refuses development settings.

### What the runner does

1. tests/run.cmd generates temporary credentials and a unique Docker Compose project name.
2. tests/compose.yaml starts MySQL 8.4 on an internal network with no published ports. Initialization loads migration 001, the category seed and tests/permissions.sql. Add later migrations to this file in order when needed.
3. The PHP runner sees a read-only project mount and temporary upload storage. DatabaseTestCase checks APP_ENV, host, schema, user and the database selected by MySQL before any feature test writes.
4. PHPUnit discovers Unit and Feature through phpunit.xml. Database tests roll back fixtures. WorkflowTest runs scripts in child processes so their sessions, concurrent workers and local upload server remain independent.
5. The launcher returns the test exit status after stopping and removing the project containers and network. Temporary MySQL data and uploads disappear with the containers. If interrupted, inspect Docker Desktop for the unique bookloop-tests project shown in the output.

### Interpreting the result

The verified baseline is 41 PHPUnit tests with 146 assertions. Twenty-seven are unit cases, seven are native database feature tests and seven run the existing workflows. Those seven check exit codes, expected PASS counts and PHP diagnostics for 262 underlying checks. Do not add these counts to the PHPUnit test total. When adding a script check, update its expected count in WorkflowTest. Browser appearance and keyboard usability still require separate verification.

## Email verification service

Run `.\tests\run.cmd` in PowerShell. The isolated test stack includes its own Mailpit inbox. Its codes disappear with the test containers and do not appear in the development inbox.

EmailVerificationService::send accepts a trusted account ID. It locks an active, unverified account and reads its address. [PHP random_int](https://www.php.net/manual/en/function.random-int.php) generates six digits, including possible leading zeroes. Only a password hash goes into MySQL. The 60-second cooldown includes exhausted codes.

The account lock stays held during local SMTP delivery. A send exception rolls back the replacement. SMTP and MySQL cannot commit atomically, so a failure after delivery could leave a delivered code unusable.

Pass verify the same trusted account ID and a string code. The address must still match. Codes expire after ten minutes. Each wrong or malformed submission counts toward five failures. Success consumes the code and records verification in one transaction. Profile email changes clear verification and invalidate pending codes. Suspension stays independent.

New registrations and changed addresses require verification. Existing addresses are exempt until changed. The Boolean flag identifies accounts subject to this rule. A NULL timestamp alone cannot distinguish older accounts from pending signups.

In development, open [registration](http://localhost:8080/register) and [Mailpit](http://localhost:8025/) in separate tabs. Register with a synthetic address. Enter the six digits within ten minutes. A pending session lasts 30 minutes. Sign in again to resume. Resends require a 60-second wait and delivery requests are limited to five per IP in five minutes. Mailpit captures all local mail, so this exercise cannot establish real mailbox ownership. Keep the inbox private.

See [OWASP guidance on single-use codes](https://cheatsheetseries.owasp.org/cheatsheets/Forgot_Password_Cheat_Sheet.html).

### Verification page

EmailVerificationService reads the latest record for the pending account and address. The page displays attempts remaining and the time until expiry and resend. JavaScript counts down from those values. The server checks the limits again on submission. With JavaScript disabled, use the single code input and reload the page for updated timing.

Change email requires the current password. The profile update locks the account, rejects verified accounts and cancels the previous code. A new pending session uses the corrected address. The 60-second cooldown applies per account and address, so a new address can receive its first code immediately. The separate IP limit still applies. If delivery fails, use the corrected address to sign in and retry.

Run `.\tests\run.cmd` for isolated checks. For a browser exercise, register a disposable address, correct it and find the new message in Mailpit. Paste all six digits into any box, including a leading zero if present. Verify that the dashboard confirms success once.

Exercise — Add a case to AccountTest::passwords for exactly 72 UTF-8 bytes using 36 repetitions of the Arabic letter ب. Run the Unit command and compare it with the existing 37-letter case.

## Phase 16 Security review

The app reads the checkout through a read-only mount. Start the stack before using the Composer commands above. They use the same image in a temporary container with write access to generate vendor files. See the [security review](security.md) for checks and limitations.
