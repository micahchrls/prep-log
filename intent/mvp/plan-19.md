# Plan: turn typed food into a draft (#19)

Spec: `intent/mvp/spec.md`, R41, R43, R44, R37, R45, R46, R21; "Coach" settings, "Sent for drafts" and "Budget".

## Changes, in order

1. **Package and settings.** Install `laravel/ai`. `config/coach.php` holds the model, the prices and both limits. Money is stored in millionths of a dollar, so $4 per million tokens is 4 per token and every sum is a whole number.
2. **`ai_requests` table:** person (emptied on account deletion), kind, model, tokens, cost, status, time. No text.
3. **`AiBudget`.** `reserve()` checks both limits and saves the worst-case cost, under one lock shared by everyone. `settle()` replaces it with the actual cost, or keeps it when usage is unknown. They are separate calls, because #21 settles when its stream ends.
4. **`AskForDraft`:** checks access, reserves, sends one request, settles, and returns data only after a normal finish. #20 reuses it.
5. **`FoodDraft`:** the instructions, the output format and the checks on the result. It uses the same rules as manual entries.
6. **Routes:** one returns a draft as JSON and saves nothing. The other saves the confirmed lines together, always marked as estimates.
7. **Today screen:** a text box above the manual form, then an editable draft with a date.

## The package's own behaviour that needs handling

- It retries once when Anthropic is busy and names a short wait. A small gateway subclass turns that off.
- It repeats a request after a `pause_turn`. `MaxSteps(1)` stops that.
- It reports missing usage as zero tokens. Zero input tokens count as unknown.
- It sends a beta header for web fetch, which the settings remove.

## Tests that prove it

- `tests/Feature/FoodDraftTest.php`: the draft, the real request body, every failure, access, saving, dates near midnight.
- `tests/Feature/AiBudgetTest.php`: both limits, resets, costs, overlapping requests, account deletion.
- `tests/Support/FakeClaude.php` fakes Anthropic's HTTP response, because the package's own fake skips the code that builds the request.

## Risks

- **Overlapping requests on PostgreSQL.** The tests use SQLite, so two processes are also run by hand against PostgreSQL.
