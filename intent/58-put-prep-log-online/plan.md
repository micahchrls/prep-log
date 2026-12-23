# Put Prep Log online: the code side

Part of issue #58. The owner's steps and the checks on the live site stay in the issue.

## Acceptance criteria

- With Laravel Cloud's mail settings (`MAIL_MAILER=resend` and `RESEND_API_KEY`), the app can create its mailer.
- A deploy starts only after CI passes on `main`, for the exact commit that passed.
- Until the deploy hook is set, `main` stays green and nothing is deployed.
- A failed deploy request fails the job, and the hook's address never appears in the log.
- The hosting choice, settings, deploy, rollback and restore steps are written down.

## What a rehearsal showed

A production build of `f448057`, without development packages, on PostgreSQL 17:

- `npm run build`, `php artisan optimize` and all migrations work.
- With `LARAVEL_CLOUD=1`, the framework trusts the proxy by itself, so links use `https://`. No code is needed.
- An address that isn't on the list is refused. The owner registers, verifies by link and reaches Today.
- Error pages show no details, cookies are secure, and the demo people can't be seeded.
- Laravel Cloud's email setup needs `resend/resend-php`, which wasn't installed.
- Laravel Cloud deploys on every push by default, without waiting for CI.

## Plan

1. `tests/Feature/ProductionMailTest.php`: a failing test that the `resend` mailer can be created. It sends nothing.
2. `composer.json` and `composer.lock`: add `resend/resend-php`. The owner approved it on 2026-12-23.
3. `.github/workflows/tests.yml`: a `deploy` job that needs `ci`, runs only for pushes to `main`, and calls the deploy hook with the commit. A newer push to a branch cancels the older run, so an older commit can't be deployed last.
4. `docs/adr/0002-host-on-laravel-cloud.md`: the host, and no server rendering.
5. `docs/architecture.md`: where it runs, settings, deploy, rollback and restore.

## Not included

- `.env.example`: project settings keep Claude out of `.env.*` files. The settings are listed in `docs/architecture.md`.
- Accounts, secrets and the first deploy, which are the owner's.
- Database connection pooling. It is off by default and one person doesn't need it.

## Risks

- **Push to deploy left on:** Laravel Cloud would still deploy without waiting. The setup steps say to turn it off.
- **Long coach answers:** Laravel Cloud's request time limit isn't in its docs. It is checked on the live site.
