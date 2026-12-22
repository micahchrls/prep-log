# Plan: log lifts and see strength trends (#12)

Spec: `intent/mvp/spec.md`, R17, R18, R19, R25, R27, R21 and R46; "e1RM" under Check-in rules; "Starter exercises".

## Changes, in order

1. **Tables.** `exercises` (owner empty for starter ones, which the migration inserts), `lift_sets`, `key_lifts`. All go with the account. A unique index on owner and lower-case name backs up the validation.
2. **Rules module.** `LiftSeries` holds the best e1RM per date for one exercise. Check-ins (#14) reuse it. A bodyweight exercise adds the latest 7-day average on or before the date, from `WeighInSeries`.
3. **Requests.** Add one to twenty equal sets at once, edit or delete each; add an exercise; choose and remove key lifts. Submitted exercises must be starter ones or the person's own. The key-lift limit is checked under a lock.
4. **Lifts screen.** The sets of one day, as food works on Today; key lifts; and an e1RM chart with its table for a chosen exercise.

## Tests that prove it

- `tests/Unit/Guidance/LiftSeriesTest.php`: e1RM by reps, best per date, bodyweight.
- `tests/Feature/LiftSetTest.php`, `ExerciseTest.php`, `KeyLiftTest.php`, `StrengthTrendTest.php`: saving, limits, other people's records, dates near midnight UTC, account deletion, what the screen gets.

## Risks

- **`lower()` handles only English letters on SQLite.** The validation compares in PHP, so the index matters only for two requests at once.
