# Plan: agree to share data with the coach (#18)

Spec: `intent/mvp/spec.md`, R37, R45, R46; "Coach", concern 11 and the 30-day note.

## Changes, in order

1. **API key setting.** `config/ai.php` reads `ANTHROPIC_API_KEY` under the name `laravel/ai` uses, so #19 can install the package without moving it. Only Anthropic is listed. `phpunit.xml` sets the key to empty with both a forced `env` and a `server` entry.
2. **Consent time** on the profile, empty by default. It goes with the account.
3. **`CoachAccess`,** one check for every coach feature: not set up, needs consent, or ready.
4. **Coach screen:** "isn't set up" without a key; what is shared and an agree button without consent; a way to withdraw after it, with or without a key.

## Tests that prove it

`tests/Feature/CoachConsentTest.php`: off by default, agree, withdraw, no key, an exported key doesn't reach the tests, tracking-only, other screens without a key, account deletion.

## Risks

- **The text can drift from what is really sent.** #19 and #21 test the request itself, and must update the text if that changes.
