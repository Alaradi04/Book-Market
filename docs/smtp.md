# BookLoop email delivery

Local development uses [Mailpit](http://localhost:8025/). Leave MAIL_TRANSPORT set to mailpit until you have an SMTP provider and an authorized sender address. Production mode rejects Mailpit. The isolated test stack always uses its own Mailpit container.

## Gmail

Use a dedicated Gmail sender if possible. Enable [2-Step Verification](https://myaccount.google.com/security) and create a [Google App Password](https://myaccount.google.com/apppasswords) for BookLoop. Some accounts cannot use app passwords. See [Google's eligibility guidance](https://support.google.com/accounts/answer/185833). Never use your regular Google password or share credentials in chat.

From the project root in PowerShell, open the private file. Preserve both database passwords.

```powershell
$env:COMPOSE_ENV_FILES = Join-Path $HOME 'bookloop.env'
notepad $env:COMPOSE_ENV_FILES
```

Update these two entries with your values. Spaces between groups of four characters in Google's app password are accepted. Leave MAIL_TRANSPORT set to mailpit or absent for now.

```dotenv
SMTP_USERNAME=your-address@gmail.com
SMTP_PASSWORD='your Google App Password'
```

Save the file. Check Gmail authentication in a temporary container without sending an email or changing the running app.

```powershell
docker compose run --rm --no-deps -e MAIL_TRANSPORT=gmail app php tests/smtp.php
```

After success, set `MAIL_TRANSPORT=gmail` in the same file and save. Recreate only the app container. This ends current local sessions. Future signup and resend requests will deliver real messages.

```powershell
docker compose up -d --no-deps --force-recreate app
docker compose exec -T app php tests/smtp.php
```

Gmail mode uses the authenticated address as the From address and fixes the server to [smtp.gmail.com with STARTTLS on port 587](https://support.google.com/mail/answer/7104828?hl=en). Generic host, port, encryption and sender overrides are ignored. Register with an inbox you control to confirm delivery. Check spam if necessary. Use [local capture](#return-to-local-capture) for synthetic accounts.

## Configure a provider

Use a provider that supports password-based SMTP authentication over STARTTLS or implicit TLS. Obtain the SMTP hostname, port, login and SMTP password from that provider. Verify the sender or domain as required. OAuth-only providers need additional integration.

Open the private file in PowerShell. Keep the existing database settings. Never commit the populated file or share its contents, expanded Compose configuration or container environment.

```powershell
$env:COMPOSE_ENV_FILES = Join-Path $HOME 'bookloop.env'
notepad $env:COMPOSE_ENV_FILES
```

Add or update these entries using your provider's values. Single quotes preserve literal dollar signs in a Compose environment file.

```dotenv
MAIL_TRANSPORT=smtp
SMTP_HOST=smtp.example.com
SMTP_PORT=587
SMTP_ENCRYPTION=starttls
SMTP_USERNAME='replace-with-smtp-login'
SMTP_PASSWORD='replace-with-smtp-password'
MAIL_FROM_ADDRESS=no-reply@example.com
```

For implicit TLS, use smtps and the port specified by the provider, commonly 465. Both modes require authentication and certificate validation. Keep APP_ENV=development for local HTTP. Use production only with HTTPS.

## Test before switching

Run from the project root with the app image built. The one-off container uses the edited configuration while the running app continues using its previous settings.

```powershell
$env:COMPOSE_ENV_FILES = Join-Path $HOME 'bookloop.env'
docker compose config --quiet
docker compose run --rm --no-deps app php tests/smtp.php
```

The check opens the encrypted connection, authenticates and disconnects without sending a message. If it fails, check the provider's SMTP settings and network access. Keep certificate verification enabled. Login success alone cannot confirm sender authorization or inbox delivery.

After the check passes, apply the configuration. This recreates the app container and ends current local sessions. Future registrations and resends will send real emails.

```powershell
docker compose up -d --no-deps --force-recreate app
docker compose exec -T app php tests/smtp.php
```

Register with a mailbox you control and confirm the code arrives. Check spam and provider delivery logs if necessary. A delivery failure leaves the account pending. Use resend after correcting the problem. BookLoop does not fall back to Mailpit on provider errors.

## Return to local capture

Set MAIL_TRANSPORT=mailpit and APP_ENV=development in the private file. Remove unused provider credentials, then run the following commands from PowerShell.

```powershell
$env:COMPOSE_ENV_FILES = Join-Path $HOME 'bookloop.env'
docker compose up -d --wait mailpit
docker compose up -d --no-deps --force-recreate app
docker compose exec -T app php tests/mail.php
```

**Exercise** With Mailpit enabled, run the local test and find the matching subject in the inbox. Then run the SMTP connection check in the app container and confirm it declines to connect in Mailpit mode.
