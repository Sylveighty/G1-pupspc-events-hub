# Instructions for Claude Code

- `REQUIREMENTS.md` is the single source of truth for this project. Read it fully before doing anything.
- Build **one stage at a time** (REQUIREMENTS.md Section 9). At the end of each stage: summarize what was built, list how to test it, and stop for confirmation before starting the next stage.
- Do not add features, libraries or files outside REQUIREMENTS.md without asking first.
- Stack: plain PHP 8 + PDO (prepared statements only) + MySQL, custom CSS, vanilla JS. No Composer, no Laravel. Target host is InfinityFree, so no shell, cron or email features.
- Never commit `htdocs/config/config.php` or real credentials. Use `htdocs/config/config.example.php`.
- Seed data must be fictional. Never use real student names, numbers or emails.
- Do not use em dashes in code comments, UI text or docs.
