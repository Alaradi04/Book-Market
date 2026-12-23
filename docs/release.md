# BookLoop installation and recovery

Use Windows PowerShell in the checkout with Docker Desktop running Linux containers and Compose v2. Stop at any failed command. The app image supplies PHP and Composer. The Node container builds CSS. Keep XAMPP Apache off or move the checkout outside htdocs.

## First installation

Follow [Docker environment](development-guide.md#phase-3-docker-environment) through the health checks. That creates the private password file, starts the stack and installs Composer packages. Leave the stack running. Keep storage/uploads/.gitkeep in the checkout so Docker can mount the private volume under the read-only source tree.

```powershell
$env:COMPOSE_ENV_FILES = Join-Path $HOME 'bookloop.env'
.\database\run.cmd migrate
.\database\run.cmd seed
docker run --rm -v "${PWD}:/work" -w /work node:22-bookworm-slim sh -c 'npm ci && npm run build'
.\tests\run.cmd
curl.exe -fsS http://localhost:8080/health
```

Open [categories](http://localhost:8080/categories) and check for Literature. Register a member, then follow [first administrator](development-guide.md#first-administrator) once. On later starts set COMPOSE_ENV_FILES again and run `docker compose up -d --wait`. If MySQL becomes unhealthy after changing credentials, recover the original private file. MySQL applies initialization passwords only on empty volumes.

## Back up a local installation

Keep the release revision, dependency locks and credentials separately. Pause external writers and scheduled jobs. Use a private encrypted directory outside the web root. The example assumes a protected home directory. Both files contain private data. Keep an encrypted off-machine copy and record both hashes separately.

```powershell
$env:COMPOSE_ENV_FILES = Join-Path $HOME 'bookloop.env'
$backup = Join-Path $HOME ("bookloop-backup-" + (Get-Date -Format yyyyMMdd-HHmmss))
New-Item -ItemType Directory -Path $backup -ErrorAction Stop
docker compose stop app phpmyadmin
if ($LASTEXITCODE) {throw 'Stop all writers first'}
docker compose exec -T db sh -c 'umask 077 && MYSQL_PWD=$MYSQL_ROOT_PASSWORD mysqldump -uroot --single-transaction --no-tablespaces --set-gtid-purged=OFF bookloop > /tmp/bookloop.sql'
if ($LASTEXITCODE) {throw 'Dump failed'}
docker compose cp db:/tmp/bookloop.sql "$backup/database.sql"
if ($LASTEXITCODE) {throw 'Copy failed'}
docker compose exec -T db rm /tmp/bookloop.sql
docker compose run --rm --no-deps -v "${backup}:/backup" app tar -C storage/uploads -czf /backup/uploads.tgz .
if ($LASTEXITCODE) {throw 'Archive failed'}
Get-FileHash "$backup/*"
docker compose up -d --wait
```

If interrupted, check the database container for a leftover /tmp/bookloop.sql, remove that temporary dump and restart the original services. Discard incomplete backups. Take a paired backup before upgrades and daily while accepting changes. Test recovery regularly.

## Restore into a separate project

**The dump can replace tables.** Use only a trusted backup and a new, unused project name with empty volumes. Use a separate PowerShell window in a matching checkout with dependencies and CSS built. Keep the original stack intact. Use another machine or stop the source web services to free port 8080. Set $backup to the actual folder. Compare hashes against the saved values before continuing.

```powershell
$env:COMPOSE_ENV_FILES = Join-Path $HOME 'bookloop.env'
$env:COMPOSE_PROJECT_NAME = 'recovery' + [guid]::NewGuid().ToString('N')
$env:COMPOSE_PROJECT_NAME
$backup = Read-Host 'Full path to trusted backup folder'
Get-FileHash "$backup/*"
```

```powershell
docker compose build app
docker compose up -d --wait db
if ($LASTEXITCODE) {throw 'Database unavailable'}
docker compose cp "$backup/database.sql" db:/tmp/bookloop.sql
if ($LASTEXITCODE) {throw 'Copy failed'}
docker compose exec -T db sh -c 'MYSQL_PWD=$MYSQL_ROOT_PASSWORD mysql -uroot bookloop < /tmp/bookloop.sql'
if ($LASTEXITCODE) {throw 'Restore failed'}
docker compose exec -T db rm /tmp/bookloop.sql
docker compose run --rm --no-deps -v "${backup}:/backup:ro" app tar -C storage/uploads -xzf /backup/uploads.tgz
if ($LASTEXITCODE) {throw 'Extraction failed'}
docker compose up -d --wait app
curl.exe -fsS http://localhost:8080/health
```

Record the project name. Compare category and listing counts, open a book photo and a profile photo, then verify sign-in and administrator access. Keep writes paused until verified. If recovery fails, stop the recovery project, return to the original shell and restart the original stack. Preserve both volume sets for diagnosis.

## Deployment checklist

- Build a versioned release from the locked dependencies. Use `composer install --no-dev --optimize-autoloader` in the release build and ship compiled CSS. The current Dockerfile relies on a source mount. Supply the release tree read-only and a persistent writable upload volume.
- Serve only public/ through HTTPS. Pass APP_ENV=production explicitly to PHP. The local Compose file does not forward it. Keep MySQL private, omit phpMyAdmin and Mailpit, separate migration credentials and review [security limitations](security.md). MailService refuses production delivery until a real provider is configured.
- Rehearse on staging with a paired backup. Check /health, login cookie flags, guest redirects, upload permissions, search and admin authorization. Monitor errors, disk usage and backup success.
- For rollback, pause writes and switch back to the previous release if the schema is compatible. Otherwise recover the matching database and photos together in isolation. Reconcile any newer writes before switching traffic.

## Phase 17 acceptance record

The rehearsal used disposable projects with separate volumes, generated credentials and alternate loopback ports. It used synthetic data only.

| Check | Result |
| --- | --- |
| Clean installation | Passed after adding the upload mount directory. Composer installed locked packages, migration and seed succeeded and Tailwind built CSS. |
| Database and uploads | Restored the SQL dump and archive into empty volumes. Literature appeared on the categories page and the web worker read both book and avatar probe files. |
| Restored HTTP routes | Health, home, books, categories, login, registration and CSS returned 200. Guest admin access returned 303 and composer.json returned 404. |
| Automated workflows | All 28 PHPUnit tests passed with 75 assertions, including the seven workflows covering core, authentication, inventory, marketplace, favorites, administration and uploads. |
| Manual sign-off | Pending full mobile and keyboard review, authenticated visual checks and production staging. Probe files verify storage recovery only. Check rendered photos with representative fixtures before launch. |

Use the [MVP checklist](requirements.md#mvp-acceptance-checks) for manual sign-off. At phone and desktop widths, navigate with Tab, Shift+Tab, Enter and Escape. Confirm visible focus, readable validation, no horizontal overflow and accessible photo controls. Repeat as guest, member and administrator. Record browser, viewport and failures before approving a release.

**Exercise** Find the two named volumes in compose.yaml. Which one would you need to recover if a restored book showed its title and price but its photo file was missing?
