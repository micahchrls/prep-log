# prep-log

Track any fitness goal (cut, bulk, recomp, maintenance or strength) with weigh-ins, macros, lifts, measurements and progress photos; get a weekly check-in that adjusts targets to that goal; and ask an AI coach questions or have it turn spoken or typed workouts and meals into log entries.

Stack: laravel. Part of the AI dev studio; studio-wide conventions load from the studio's root `CLAUDE.md`.

Laravel Boost guidelines (generated, refreshed by `boost:update`): @AGENTS.md

## Commands

- Dev servers (app, queue, logs, Vite): `composer run dev`
- Tests: `php artisan test --compact` (one test: `--filter=TestName`)
- PHP format: `vendor/bin/pint --dirty`
- Frontend format and lint (Vite+): `npm run check`; `npm run check:fix` rewrites files
- Everything CI runs: `composer ci:check`
- Routes: `php artisan route:list --except-vendor`
- Database: PostgreSQL in the local Docker container `pg` on port 5433 (database `prep_log`). Tests use SQLite in memory.
- Laravel Boost is installed: prefer its documentation search for version-specific Laravel/Inertia APIs.

## Verifying your work

Healthy means exit 0 for each; under Claude Code the PHP tools print a one-line JSON result (`"result":"passed"`).

- Tests: `php artisan test --compact` (no failures or skips you didn't expect)
- PHP format: `vendor/bin/pint --test --dirty`
- PHP static analysis: `vendor/bin/phpstan analyse --memory-limit=1G` (`errors: 0`)
- TypeScript: `npm run types:check` (no output)
- Frontend format and lint: `npm run check` (two `pass:` lines)
- Build: `npm run build` (Vite ends with `✓ built in …`)

Run all of them before reporting any task complete, and paste the output. If a test fails, fix the code, not the test.

## Studio workflow

- Every change has a folder `intent/<slug>/` at the repo root, the source of truth for what was asked and decided. GitHub issues only link to it.
    - Feature: `intent.md` (`/studio:to-intent`) and `spec.md` (`/studio:to-spec`) merge together in a planning PR; then one `plan-<issue>.md` per ticket.
    - Small change: `intent/<issue>-<slug>/plan.md` with the acceptance criteria at its top.
    - Spike: no folder.
- superpowers skills save specs and plans in that folder, never in `docs/superpowers/`.
- Sessions start in plan mode, which blocks file edits. Leave it (`Shift+Tab`) before `/studio:grill-with-docs`, `/studio:to-intent`, `/studio:to-spec`, `/studio:architecture` or `/studio:to-tickets`: they write files. A plan names the files that change, the order, the risks, and the tests that prove it, citing the spec's R-numbers. Commit the approved plan on the ticket branch; if the work departs from it, update the plan in the same commit.
- Work happens on a branch per ticket (`<issue-number>-<slug>`), never directly on `main`. Open a PR; CI must be green before merge.
- One failing test first, then the smallest change that passes it. If a test looks wrong, stop and tell the user instead of editing it to pass. A hook asks before Claude's edit tools change a test that already exists on `main`; it can't see shell edits, so the PR's test-diff check is the backstop.
- A good test fails when the behaviour breaks and still passes when only the internals change. Report a test that doesn't.
- Before reporting a task done, run every check under "Verifying your work" and paste the output. A Stop hook runs type-check and lint on uncommitted code. For user-facing changes, also run `/verify` on the running app.
- Before the PR: `/code-review`, then for features the `studio:spec-reviewer` agent against the spec and plan.
- The architecture lives in `docs/architecture.md` (`/studio:architecture`, C4 context and containers, data model, key flows), with an interactive artifact generated from it. Update it in the PR that changes the architecture; refresh the artifact after a feature's last ticket merges. It's for people: don't load it into this file.
- Code-level decisions go in `docs/adr/` (format from `/studio:domain-modeling`); domain terms go in `GLOSSARY.md`.
- A mistake made twice gets a type, lint or CI check if one can catch it cheaply, otherwise a test, otherwise a line under Gotchas. Show the check fails on the real mistake. Hooks are only for rules that must hold every time. Keep this file under 200 lines; never describe architecture Claude can read from the code.

## Gotchas

- `composer types:check` / `composer test` crash PHPStan when the local `php.ini` caps `memory_limit` at 128M. Use `vendor/bin/phpstan analyse --memory-limit=1G`, or raise the limit.
- Boost's files (`AGENTS.md`, `.claude/skills/`, `.mcp.json`, `boost.json`) are generated and gitignored; only `CLAUDE.md`, `.claude/settings.json` and `.claude/hooks/` are tracked. After a fresh clone run `php artisan boost:update` (composer also runs it after `composer update`).
- Run Vite+ (`npm run check`) only inside this repo's own git checkout: outside one, the studio's `projects/*` ignore rule hides every file and it fails with "Expected at least one target file".
