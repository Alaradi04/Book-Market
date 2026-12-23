# Phase 16 security review

## What changed

- Session records the sign-in time and last activity. On the next session request it expires a login after 30 minutes of inactivity or 12 hours total. Docker enables strict, cookie-only sessions. Cookies use HttpOnly and SameSite=Lax. Local HTTP omits Secure. Use HTTPS and explicitly configure the production environment before deployment. See [PHP session settings](https://www.php.net/manual/en/session.security.ini.php).
- Response restricts browser resources, framing, referrers and caching. Blob images remain available for photo previews. See [OWASP header guidance](https://cheatsheetseries.owasp.org/cheatsheets/HTTP_Headers_Cheat_Sheet.html).
- Apache serves public/ and records the method, path, time and status without query strings. PHP logs errors with display disabled. Keep logs private because paths and errors can contain personal data.
- The app mounts source read-only. The web worker can write to private book and profile photo directories in the uploads volume. Existing image validation and re-encoding still apply.
- The checkout also sits under XAMPP htdocs. The root .htaccess denies requests through that parent site. This depends on [Apache override settings](https://httpd.apache.org/docs/2.4/howto/htaccess.html). Keep secrets outside the checkout and prefer a location outside htdocs.

## Checks

Run from PowerShell with the development stack running.

```powershell
$env:COMPOSE_ENV_FILES = Join-Path $HOME 'bookloop.env'
.\tests\run.cmd
docker compose exec -T app composer audit --locked --no-interaction
docker compose exec -T -u www-data app sh -c 'test ! -w public && test -w storage/uploads/books && test -w storage/uploads/profiles'
curl.exe -s -D - -o NUL http://localhost:8080/login
```

Keep Set-Cookie values private. The isolated suite passed 28 tests with 75 assertions. Review covered prepared queries, output escaping, CSRF, ownership, administrator access and uploads. Composer and npm lockfile audits reported no known advisories at review time.

Docker returned 404 for /.env, /composer.json and /storage/uploads/books/. A guest request to /admin/dashboard returned 303. The access log recorded /books without its test query. With XAMPP stopped, an isolated Apache server using AllowOverride All returned 403 for both /Book-Market/README.md and /Book-Market/public/index.php. The actual host server remains untested.

## Email verification and permissions

Access::current reloads the active account on each protected request and before revealing seller contact. It clears the member session when the credential stamp changes or required email verification is missing. Roles grant no exemption. Accounts created before migration 004 keep access until an email change. Application registration explicitly requires verification. Direct database inserts default to the legacy exemption, so use registration to create accounts.

| Account state | Access |
| --- | --- |
| Pending verification | Public browsing, prices and the pending verification flow. No private contact or member tools. |
| Verified or legacy active member | Member tools and eligible seller contact. Admin pages require an admin role. |
| Suspended | Public browsing only. A code cannot reactivate an account. |

First-admin provisioning checks eligibility. Inventory writes and administrative activation changes recheck eligibility under database locks. A pending browser session stops working once another session verifies the address.

Run `.\tests\run.cmd` in PowerShell with Docker running. The isolated workflows cover pending reads and writes, stale sessions, seller contact and admin access. Mailpit is a local test inbox. Anyone with inbox access can read its codes. Do not expose it publicly.

**Exercise** Register a disposable account, leave verification open and visit Favorites in another tab. Complete verification in the first tab and reopen Favorites to compare the results.

## Remaining risks

The application database account has SELECT, INSERT, UPDATE and DELETE on bookloop.* only. It can still modify roles directly. Restrict administrative credentials and review column grants before deployment. Keep phpMyAdmin local. The login limiter uses local state that resets on container replacement.

**Exercise** Open the browser Network panel, reload /login and find Cache-Control and X-Frame-Options. Check for no-store and DENY. Which one prevents embedding the page in a frame?
