# prep-log

Track any fitness goal (cut, bulk, recomp, maintenance or strength) with weigh-ins, macros, lifts, measurements and progress photos; get a check-in every two weeks that adjusts targets to that goal; and ask an AI coach questions or have it turn spoken or typed workouts and meals into log entries.

Stack: laravel. Part of the AI dev studio; studio-wide conventions load from the studio's root `CLAUDE.md`.

## Commands

- Dev servers (app, queue, logs, Vite): `composer run dev`
- Tests: `php artisan test --compact` (one test: `--filter=TestName`)
- PHP format: `vendor/bin/pint --dirty`
- Frontend format and lint (Vite+): `npm run check`; `npm run check:fix` rewrites files
- Everything CI runs: `composer ci:check`, then the browser test and `composer audit` and `npm audit`
- Browser test (signs in, opens Today): `npm run build`, then `vendor/bin/pest tests/Browser`. Once per machine: `npx playwright install chromium`. `php artisan test` leaves it out
- Routes: `php artisan route:list --except-vendor`
- Database: PostgreSQL in the local Docker container `pg` on port 5433 (database `prep_log`). Tests use SQLite in memory.
- Laravel Boost is installed: prefer its documentation search for version-specific Laravel/Inertia APIs.

## Verifying your work

Healthy means exit 0 for each; under Claude Code the PHP tools print a one-line JSON result (`"result":"passed"`).

- Tests: `php artisan test --compact` (no failures or skips you didn't expect)
- PHP format: `vendor/bin/pint --test --dirty`
- PHP static analysis: `composer types:check` (`errors: 0`)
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

## Agent skills

### Issue tracker

Tickets are GitHub issues in `micahchrls/prep-log`; intent, spec and plans stay in `intent/<slug>/`. See `docs/agents/issue-tracker.md`.

### Domain docs

Single-context: one `GLOSSARY.md` and `docs/adr/` at the repo root. See `docs/agents/domain.md`.

## Gotchas

- Boost owns the generated guidelines block at the end of this file and replaces it on `php artisan boost:update`. Edit above it, never inside it, and never write its opening tag elsewhere in this file: Boost's regex would swallow everything from there to the closing tag.
- Boost's files (`AGENTS.md`, `.claude/skills/`, `.mcp.json`, `boost.json`) are generated and gitignored; only `CLAUDE.md`, `.claude/settings.json` and `.claude/hooks/` are tracked. After a fresh clone run `php artisan boost:update` (composer also runs it after `composer update`).
- Run Vite+ (`npm run check`) only inside this repo's own git checkout: outside one, the studio's `projects/*` ignore rule hides every file and it fails with "Expected at least one target file".
- Vite+ formats Markdown and JSON too: after writing files under `intent/` or `docs/`, run `npm run check:fix`, or CI's `npm run check` fails.

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.5. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== inertia-laravel/core rules ===

# Inertia

- Inertia creates fully client-side rendered SPAs without modern SPA complexity, leveraging existing server-side patterns.
- Components live in `resources/js/pages` (unless specified in `vite.config.js`). Use `Inertia::render()` for server-side routing instead of Blade views.
- ALWAYS use `search-docs` tool for version-specific Inertia documentation and updated code examples.
- IMPORTANT: Activate `inertia-react-development` when working with Inertia client-side patterns.

# Inertia v3

- Use all Inertia features from v1, v2, and v3. Check the documentation before making changes to ensure the correct approach.
- New v3 features: standalone HTTP requests (`useHttp` hook), optimistic updates with automatic rollback, layout props (`useLayoutProps` hook), instant visits, simplified SSR via `@inertiajs/vite` plugin, custom exception handling for error pages.
- Carried over from v2: deferred props, infinite scroll, merging props, polling, prefetching, once props, flash data.
- When using deferred props, add an empty state with a pulsing or animated skeleton.
- Axios has been removed. Use the built-in XHR client with interceptors, or install Axios separately if needed.
- `Inertia::lazy()` / `LazyProp` has been removed. Use `Inertia::optional()` instead.
- Prop types (`Inertia::optional()`, `Inertia::defer()`, `Inertia::merge()`) work inside nested arrays with dot-notation paths.
- SSR works automatically in Vite dev mode with `@inertiajs/vite` - no separate Node.js server needed during development.
- Event renames: `invalid` is now `httpException`, `exception` is now `networkError`.
- `router.cancel()` replaced by `router.cancelAll()`.
- The `future` configuration namespace has been removed - all v2 future options are now always enabled.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== wayfinder/core rules ===

# Laravel Wayfinder

Use Wayfinder to generate TypeScript functions for Laravel routes. Import from `@/actions/` (controllers) or `@/routes/` (named routes).

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

=== inertia-react/core rules ===

# Inertia + React

- IMPORTANT: Activate `inertia-react-development` when working with Inertia React client-side patterns.

</laravel-boost-guidelines>
