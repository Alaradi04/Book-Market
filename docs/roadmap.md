# Implementation and verification roadmap

Each row is a separate approval gate. Before edits explain the design and affected files. After each increment document communication between components, commands, actual results, unresolved issues and a short exercise. Wait for approval before advancing.

| Phase | Deliverable and purpose | Exit check |
|---|---|---|
| 1 Design | README and docs define boundaries before code | Review ERD, workflows, risks and MVP checklist |
| 2 Initialization | Git, ignore rules, Composer PSR-4 and minimal project skeleton | Validate manifest, autoload a class and check ignored secrets |
| 3 Environment | Dockerfile, Apache, Compose and environment template isolate runtime | Verify PHP extensions, local ports, healthy MySQL, persistence and private paths |
| 4 Data | Versioned migrations and repeatable category seed for all 13 specified categories | Migrate isolated database, seed twice, exercise constraints and inspect query plans |
| 5 Core | Front controller, router, PDO, sessions, CSRF, response and error views | Smoke-test route matching, method override, denied writes and error pages |
| 6 Identity | Registration, login, logout, rate limits, role middleware and private initial admin procedure | Test duplicate emails, hashing, throttling, role injection and revoked sessions |
| 7 Layout | Local Tailwind pipeline, reusable navigation, forms, alerts, dialogs and cards | Build CSS and check focus, contrast and mobile layouts |
| 8 Inventory | Book model, service, shared forms, validation, status and soft deletion | Test with fixture image rows in isolation. Keep public creation closed until real uploads work |
| 9 Images | Private uploads, gallery editing, image route and recovery | Test malicious files, concurrent primary changes, failed writes and enable complete creation |
| 10 Discovery | Home, categories, cards, detail gallery and related copies | Verify visibility and empty states with mixed fixtures |
| 11 Search | Query validation, filters, sorting and pagination | Replay bookmarked URLs and check duplicates and page boundaries |
| 12 Member area | Dashboard, My Books, profile, avatar and password changes | Reconcile counts and verify identity checks and owner isolation |
| 13 Favorites | Save, remove and list through composite key | Repeat saves and change availability |
| 14 Administration | Sidebar, statistics, moderation, users and categories | Test all routes as member and admin, concurrent deactivation and assigned categories |
| 15 Regression suite | Consolidate earlier checks into PHPUnit unit and feature suites | Run every MVP scenario applicable to automation on a separate test database |
| 16 Security | Review sessions, permissions, SQL, escaping, uploads, logging and credentials | Repeat negative tests and verify least privilege and private storage |
| 17 Release preparation | Finish setup, backup, restore and deployment documentation | Rehearse clean installation and recovery, then complete acceptance checklist |
| 18 Optional enhancements | Scope separately after MVP approval | Agree on new acceptance criteria before changing schema |

The specification also uses “Phase 2” and “Phase 3” for future feature groups. These are distinct from implementation steps 2 and 3.

- First enhancement group includes private conversations and messages with blocking, reporting, rate limits and privacy controls, notifications, email verification, password reset and Arabic/RTL.
- Later candidates include ISBN lookup, advanced search, reservations, ratings, audit logs, exchanges and analytics. Payments remain excluded.
