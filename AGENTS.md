# Working on BookLoop

Read README.md and the relevant guides in docs/ before editing. Follow docs/roadmap.md in order. Stop after each phase for explicit approval. Distinguish the numbered implementation steps from future feature groups.

Inspect existing files and dependencies first. Explain proposed changes, responsibilities, assumptions and risks before editing. Preserve unrelated work. Explain new dependencies, layers and tables before introducing them.

Use native PHP 8.3+, Composer PSR-4 under BookLoop\, MVC, PDO and server-rendered templates. Keep business rules shared between member and admin operations. Follow docs/requirements.md and docs/database.md for visibility and ownership. Keep credentials and uploads private. Never run destructive tests on development or production data.

Teach as you go. Update documentation, explain how components interact, provide reproducible commands, run available checks and report actual results and gaps. End each phase with a small exercise.
