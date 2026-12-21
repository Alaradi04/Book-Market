# Proposed architecture

One MVC application keeps shared inventory rules in one place. Controllers coordinate HTTP, models own PDO queries and services handle multi-step operations. Simple reads can call models directly. Admin and member actions reuse book services.

## System

```mermaid
flowchart LR
 Browser --> Apache --> PHP["PHP MVC application"]
 PHP -->|PDO| DB[(MySQL)]
 PHP --> Files[(Private uploads)]
 Local[Local operator] --> PMA[phpMyAdmin] --> DB
```

## Request lifecycle

```mermaid
flowchart TD
 A["public/index.php"] --> B[Router]
 B --> C[Session, CSRF and role middleware]
 C --> D[Controller]
 D --> E[Service] --> F[Model]
 D --> F
 F --> G[(MySQL)]
 G --> H[Controller response]
 H --> I[Escaped view or redirect after write]
 C -->|Denied| J[Login redirect or 403]
 B -->|Missing| K[404]
```

Validate input server-side, bind query values and map sort names to fixed SQL. Escape HTML with htmlspecialchars. Redirect successful forms with flash notices. Return field errors with safe values, excluding passwords and files. Log sanitized diagnostics and render generic 500 errors.

## Authentication

```mermaid
flowchart TD
 A[Validated CSRF token] --> B{Registration?}
 B -->|Yes| C[Validate and hash password] --> D[Insert regular user and redirect to login]
 B -->|No| E[Check rate limit and load account]
 E --> F{Password valid and active?}
 F -->|No| G[Generic rejection or throttle]
 F -->|Yes| H[Rotate session ID and store user ID]
 H --> I[Reload current role and activation on protected requests]
```

Use password_hash and password_verify, HttpOnly and SameSite cookies, Secure under HTTPS and session destruction on logout. Require current password for sensitive edits. Allowlist writable fields. Derive seller and role server-side.

## Book creation

```mermaid
flowchart LR
 A[Authenticated form] --> B[Validate metadata and category]
 B --> C[Prepare photos]
 C --> D[Begin transaction and recheck seller]
 D --> E[Insert book and image rows]
 E --> F[Commit] --> G[Redirect to detail]
 E -->|Failure| H[Rollback and clean new files]
```

## Image upload

```mermaid
flowchart TD
 A[Upload] --> B[Check status, size, MIME and dimensions]
 B --> C[Decode and re-encode without metadata]
 C --> D[Write random private filename]
 D --> E[Lock book on edit and check owner or admin]
 E --> F[Validate final count and primary]
 F --> G[Commit changes] --> H[Remove detached files]
 E -->|Denied| I[Rollback and clean new files]
 F -->|Invalid| I
```

Limit decoded pixels before decoding. Ignore original filenames. Resolve image IDs through visibility checks, canonical path containment, correct MIME and nosniff. Keep profile uploads separate.

## Availability

```mermaid
stateDiagram-v2
 [*] --> Available : publish
 Available --> Sold : set sold_at
 Sold --> Available : clear sold_at
 Available --> Deleted : set deleted_at
 Sold --> Deleted : set deleted_at
```

Deactivation changes visibility independently of book state.

## Proposed tree

Create directories only when needed.

```text
Book-Market/
  app/
    Core/           Router, database connection, session and response helpers
    Middleware/     Guest, active account, admin and CSRF checks
    Controllers/    HTTP handlers including Admin/
    Models/         User, Category, Book, BookImage and Favorite queries
    Services/       Authentication, book changes and image handling
    Views/          Layouts, components, feature templates and errors
    Helpers/        Shared view helpers as needed
  config/           Environment-backed settings
  public/           index.php, rewrite rules and built assets only
  resources/css/    Tailwind source
  routes/web.php    Route definitions
  database/         migrations/ and seeders/
  storage/          uploads/books/, uploads/profiles/ and logs/
  tests/            Unit/ and Feature/
  docker/           Dockerfile and Apache configuration
  docs/             Design and development references
  compose.yaml
  composer.json
  package.json
  phpunit.xml
  .env.example
  .gitignore
  .dockerignore
  README.md
```
