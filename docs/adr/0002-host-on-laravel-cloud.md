# Host on Laravel Cloud

Prep Log runs on Laravel Cloud's Starter plan, with its Serverless Postgres, and Resend for email. One person maintains the app, so not having a server to patch and back up matters more than the lowest price or full control. We gave up portability of the setup: moving away means recreating the settings, email and deploys elsewhere. The app itself stays an ordinary Laravel app on PostgreSQL.

## Considered options

- **Laravel Forge with a server:** rejected because we would look after the server, and its pricing page lists database backups only on the $39 plan.
- **Railway:** a similar price, rejected because more of the Laravel setup is done by hand.
- **AWS:** rejected because permissions, builds, deploys and updates would be ours to set up. On Lightsail, a small server is about $5 a month and a managed database starts at $15.

Prices were checked on 2026-12-23.

## Consequences

- **CI decides when to deploy.** Laravel Cloud's own push to deploy doesn't wait for CI, so it is turned off, and the `deploy` job in `.github/workflows/tests.yml` calls the deploy hook after the checks pass.
- **No domain at first.** The owner uses the free `laravel.cloud` address and Resend's test sender, which can only email the owner. Inviting anyone needs a domain.
- **No server rendering in production** (`INERTIA_SSR_ENABLED=false`). It mainly helps search engines, and almost every page is behind a sign-in. It would add a process to run.
- **Files on disk don't last.** Anything a person uploads later, such as progress photos, needs object storage.
- **The app and its database sleep when idle.** The first visit after a quiet spell is slightly slower.
