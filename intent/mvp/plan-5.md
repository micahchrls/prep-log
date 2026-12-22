# Plan: invite-only sign-up and app navigation (#5)

Spec: `intent/mvp/spec.md`, R1 and R7.

## Changes, in order

1. **Invite list (R1).** `config/auth.php` gets `registration_allowed_emails`, the raw comma-separated value of `REGISTRATION_ALLOWED_EMAILS`. `CreateNewUser` parses it and refuses any email that isn't on it, ignoring case and spaces. An empty list refuses everyone. Changing the email of an existing account isn't restricted: R1 covers registering only.
2. **Test configuration.** `phpunit.xml` sets the list to `test@example.com`, the email the existing test registers with, as a forced `env` entry plus a `server` entry.
3. **Screens (R7).** Routes `trends`, `lifts`, `body` and `coach` behind `auth` and `verified`. `dashboard` keeps its name and address and renders Today. Each says what will be there.
4. **Navigation (R7).** One list of five screens feeds the sidebar (768 px and wider) and a new bottom bar (narrower).
5. **Home page (R7).** Replaces the starter page. The unused header layout goes too, because it holds the other starter links. The Laravel logo becomes Prep Log's own mark.
6. **`docs/architecture.md`.** Drop "(planned)" from the allowed-email parts.

## Tests that prove it

`tests/Feature/Auth/InviteOnlyRegistrationTest.php` (R1): listed in any case, listed with spaces, unlisted, empty list.
`tests/Feature/NavigationTest.php` (R7): each screen opens for a signed-in person and sends a guest to sign in. No test checks the temporary text.

## Risks

- **Locks everyone out until the owner sets the variable.** Intended by R1; the PR names the variable.
- **Existing registration test** depends on the test configuration above.
