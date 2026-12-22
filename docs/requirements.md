# Requirements and review decisions

## Functional scope

Guests browse categories and individual copies, search, filter, sort, paginate, register and sign in. Members also publish immediately, manage inventory, save favorites and maintain a profile. Every member can sell. Administrators retain member features and manage all books, accounts and categories with live statistics.

Each physical copy belongs to one seller and category. Duplicate titles, authors and ISBNs are valid. Exclude payments, orders, checkout, carts, shipping and delivery.

## Quality requirements

- Keep one deployable MVC application, reusable templates and small services. Use the specified stack without extra frameworks.
- Build English-first responsive pages with semantic labels, keyboard navigation, visible focus, meaningful alt text, sufficient contrast and logical spacing for future RTL. Use forest green #244C38, warm #F8F7F2 backgrounds, white cards and restrained shadows.
- Enforce permissions, privacy, server validation and safe file handling. Use transactions, persistent volumes, indexed queries, stable pagination and isolated tests.

## Decisions needing review

| Issue | Proposed resolution |
|---|---|
| Contact requested but messaging deferred | Follow section 17. Show “Contact Seller unavailable” and explain the limitation on the dashboard. Buyers cannot arrange a sale through the MVP. |
| Sold visibility | Hide from discovery and related results. Keep direct detail links and labeled favorites. Block new contact. |
| Inactive sellers and deleted books | Hide public details, images and favorite cards too. Allow admins to moderate inactive inventory. Recheck activation on each request. |
| Category deletion | Include soft-deleted references in deletion checks. Require reassignment first. Agree on retention before purging anything. |
| Admin lockout | Provision the first admin privately. Serialize activation changes and prevent self-deactivation and loss of the last active admin. |
| Profile privacy | Label the public display name. Keep email private. Warn against contact details in descriptions or photos. Metadata stripping cannot remove text visible in images. |
| Login throttling | Decide shared counter storage and expiry before phase 6. Session counters alone are insufficient. No extra table assumed. |
| Unspecified validation limits | Agree on password, year and decoded image limits before implementing those forms. |

## WhatsApp contact extension

Guests can browse books, prices and seller display names. Keep phone numbers and WhatsApp URLs out of guest responses. Only signed-in active members may access contact for an available listing from an active seller who has opted in on both profile and listing. Sold and deleted listings cannot offer contact. A listing-specific number takes precedence over the profile number. Without either number, omit the action.

Profile and listing controls are available. Only owners can change contact preferences. Admin moderation preserves them. Buyer contact and internal messaging remain deferred.

## MVP acceptance checks

Use two members, an admin, an inactive seller and multiple pages of copies.

- [ ] Guests see search, navigation, featured categories, recent/new/used sections, footer and useful empty states. Protected actions require login.
- [ ] Registration rejects duplicate or malformed email, weak or mismatched passwords and role escalation. Verify hashes, valid and invalid login, throttling, session rotation, logout and inactive-session rejection.
- [ ] Members change name and avatar. Email and password changes require current identity verification. Public pages disclose no private fields.
- [ ] The same seller can publish duplicate titles and ISBNs. Reject bad checksums, negative or overprecision prices, invalid condition, year and missing category. Preserve safe fields with inline errors.
- [ ] Require 1–5 valid JPEG, PNG or WebP photos up to 5 MB each. Reject corrupt and spoofed files. Preview, replace, remove and change primary. Concurrent edits preserve one primary and at least one photo. Failed saves leave no partial listing.
- [ ] Cards show only the primary photo, title, author, seller, category, condition and BHD price with three decimals. Details show selectable thumbnails, fallback, description, language, optional metadata, date, status, contact limitation and related available copies.
- [ ] Shared URLs reproduce title, author or ISBN search, category, condition, language, inclusive price bounds, newest/oldest or ascending/descending price and page. Ties are stable.
- [ ] Owners filter inventory, edit, confirm deletion, mark sold and relist. Check timestamps and dashboard totals, available, sold and recent books. Sold, deleted and inactive inventory disappear from discovery.
- [ ] Changing IDs cannot modify another member’s books or photos. Saving twice creates one favorite. Sold favorites remain removable.
- [ ] Admin pages reject members. Admins can sell, search and moderate inventory, inspect users and their books, toggle activation safely and manage categories. Referenced categories resist deletion.
- [ ] Admin totals match fixtures for users, active users, categories, books, available, sold, new and used. Recent users and books are current. Sales are labeled seller-reported and unverified.
- [ ] Forged CSRF tokens, unsafe methods, invalid sorts and arbitrary paths fail safely. Custom 403/404/500 pages disclose no internals.
- [ ] Keyboard and mobile checks pass across all layouts. Data survives container recreation. PHPUnit passes against an isolated database.
