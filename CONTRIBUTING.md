# Contributing to FlowDesk

## Local workflow

1. Create a feature branch from `main`.
2. Configure the database using `SETUP.md`.
3. Keep PHP endpoints small and validate request input before database access.
4. Run `php -l` against changed PHP files before opening a pull request.
5. Describe the user-facing behavior and verification steps in the pull request.

## Commit guidance

Use short, imperative commit messages. Keep each commit focused so it can be reviewed or reverted independently. Do not commit credentials, production database dumps, or generated server logs.
