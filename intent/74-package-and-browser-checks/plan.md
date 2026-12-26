# Check packages and sign-in in CI

Issue: #74

## Acceptance criteria

- `composer audit` and `npm audit` report no known security problems.
- CI shows a failed check when a package has one.
- Dependabot proposes Composer and npm updates, not only GitHub Actions.
- CI signs in and opens Today in a real browser, and fails if the page breaks.
- `php artisan test` still works without a browser installed.
- The PR template asks for the `/security-review` result.
- No existing test is edited.

## Plan

1. Update `spomky-labs/pki-framework` (1.6.4 to 1.7.0), the one package `composer audit` names.
2. `tests.yml`: a separate `audit` job runs both audits. A newly found problem shows up red, but doesn't stop a deploy or the tests.
3. `dependabot.yml`: weekly Composer and npm updates, with minor and patch versions in one PR each. `vite` and `vite-plus` are left out: `package.json` repeats vite's version under `overrides`, and npm refuses to install when the two differ.
4. `tests/Browser/SignInTest.php`, with Pest's browser plugin and Playwright: fill in the sign-in form, land on Today, no JavaScript errors. It runs at the end of the `ci` job. It stays out of the suites in `phpunit.xml`, so `php artisan test` doesn't need a browser.
5. A `/security-review` line in the PR template.

## Proof

- The audit is a failing check: exit 1 before the update, 0 after.
- An error thrown in `today.tsx` fails the browser test. The feature tests for Today and navigation still pass with it, because they never run the page's JavaScript.

## Risk

- Low for the app: the only package that changes in production is `pki-framework`, one minor version, used for passkeys. The rest is for development.
- Playwright stays on 1.65: Pest's plugin can't run 1.66 yet (pestphp/pest#2125). Dependabot skips it until then.
