# HTTP contract

GET /books/{id} checks the active session before looking up seller contact. The separate lookup requires an available, visible book and both sharing flags. It returns the book override or falls back to the seller profile. Guests receive a sign-in prompt on available books. The external WhatsApp link uses the configured APP_URL and an encoded draft containing the title, BHD price and listing URL. No message is sent by BookLoop.

**Exercise** Compare an opted-in listing while signed in and in a private browsing window. Check that the guest HTML contains neither the saved number nor wa.me. Run `.\tests\run.cmd` to repeat the isolated checks.

Registration accepts an optional `whatsapp_number`. AuthService uses the same number validation as My profile. User stores the normalized number with the new account and leaves sharing disabled. Omit the field or leave it blank to store NULL.

Phase 14 implements all admin routes below. The shared admin registration helper requires an active administrator. Admin book queries accept q, category (numeric ID), seller (numeric ID), status (available or sold), condition and page. User search accepts q and page. Account status changes require is_active=0 or 1 and confirm=yes. Category forms accept name, slug and description. Deletion requires confirm=yes. All writes require CSRF tokens.

Phase 13 adds GET /favorites with 12 visible copies per page. POST /favorites/{bookId} saves a copy and DELETE /favorites/{bookId} removes it. These routes require an active account. Both writes use CSRF protection and the session identity. Successful forms redirect to an allowed local marketplace URL or /favorites. Saving a missing or hidden copy returns 404.

Phase 12 protects GET /dashboard, GET /profile, GET /profile/avatar, PATCH /profile and PATCH /profile/password with active-member middleware. The avatar route has no account ID and returns only the signed-in member’s image. Submit multipart profile updates with name, email, optional avatar[] and current for email changes. Password updates require current, password and confirmation. Both forms require a CSRF token.

Phase 10 implements GET /books, /books/{id}, /categories and /categories/{slug}. Each page shows up to 12 copies. Unknown categories and hidden copies return 404. Direct links to sold copies remain available with sold status.

Phase 11 supports the same search parameters on /books and /categories/{slug}. Example GET /books?q=history&category=academic-textbooks&condition=used&language=English&min=0&max=5.500&sort=price_asc&page=1. The category value is a slug. A category conflicting with the path returns 400. Omit blank filters. Invalid price ranges return 422 with field errors. Invalid sort, condition, page or array input returns 400.

Phase 8 adds GET /my-books, /my-books/create and /my-books/{id}/edit, PATCH /my-books/{id} and /my-books/{id}/status and DELETE /my-books/{id}. Inventory accepts status=all, available or sold and a positive page. Send is_sold=1 or 0 for availability and confirm=yes for deletion. Owner and admin writes recheck the current role and active account inside a transaction.

Phase 9 enables POST /my-books. Use multipart forms for creation and editing with photos[], optional remove[] image IDs and optional primary set to saved-ID or new-INDEX (zero based). GET /images/{id} serves the stored WebP through an ID lookup. Missing files for visible rows redirect to a placeholder. Deleted copies and unknown IDs return 404. Only administrators may view inactive inventory photos.

Phase 6 implements GET / and /health, GET and POST /register and /login, POST /logout and the two dashboard GET routes. The admin dashboard requires an active administrator. The health check skips session creation and returns plain text with 200 or 503.

Use a hidden _token field from Csrf::token() on POST forms. Set _method to uppercase PATCH or DELETE for updates or removal. Invalid overrides return 400. Raw PATCH and DELETE request bodies are not parsed yet.

Paths grouped in a row share the same access rule. Braces identify route parameters.

| Access | Method | Paths |
|---|---|---|
| Public | GET | /, /books, /books/{id}, /categories, /categories/{slug}, /images/{id} |
| Guest | GET, POST | /register, /login |
| Pending registration or email change | GET, POST | /verify-email |
| Pending registration or email change | POST | /verify-email/resend |
| Pending registration or email change | POST | /verify-email/change |
| Active member | POST | /logout |
| Active member | GET | /dashboard, /favorites, /profile |
| Active member | PATCH | /profile, /profile/password, /profile/whatsapp |
| Active member | POST, DELETE | /favorites/{bookId} |
| Active member | GET | /my-books, /my-books/create, /my-books/{id}/edit |
| Active member | POST | /my-books |
| Active member | PATCH | /my-books/{id}, /my-books/{id}/status |
| Active member | DELETE | /my-books/{id} |
| Admin | GET | /admin/dashboard, /admin/users, /admin/users/{id}, /admin/categories |
| Admin | PATCH | /admin/users/{id}/status |
| Admin | POST | /admin/categories |
| Admin | PATCH, DELETE | /admin/categories/{id} |
| Admin | GET | /admin/books, /admin/books/create, /admin/books/{id}/edit |
| Admin | POST | /admin/books |
| Admin | PATCH | /admin/books/{id}, /admin/books/{id}/status |
| Admin | DELETE | /admin/books/{id} |

Use POST-only method overrides for PATCH and DELETE. Verify CSRF on every write including login. GET never changes business state. Check owner or administrator for each book mutation and scope image IDs to that book. Derive favorite user from session. Apply admin middleware to the entire admin group.

Use `q`, `category`, `condition`, `language`, `min`, `max`, `sort` and `page` on /books. Allow newest, oldest, price_asc and price_desc. Default to newest. Preserve filters across pages and use id as final tie-breaker. Paginate all book collections with fixed first-page previews on home and dashboard. Allow status filters on management pages only.

Redirect unauthenticated page requests to login. Return 403 for forbidden operations, 404 for missing or hidden resources, 405 for unsupported methods, 422 for validation errors, 429 for throttling and 500 for unexpected failures. Use 303 after successful forms.
