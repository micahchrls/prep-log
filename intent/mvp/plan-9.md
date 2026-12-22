# Plan: start a goal and get starting targets (#9)

Spec: `intent/mvp/spec.md`, R8, R9, R12, R13, R4, R21, R46, "Starting targets" and "Macro rules". ADR 0001.

## Changes, in order

1. **Rules module.** `App\Guidance`, plain PHP without database, clock, config or AI access:
    - `Rules`: every number the owner may tune, in one file.
    - `BodyFigures`: BMI, reference weight, resting and maintenance calories, calorie floor.
    - `Macros`: whole grams, their calories, and `Macros::fit()`, the macro rules every calculated target goes through.
    - `StartingTarget`: a goal's first target with the figures behind it.
2. **Data.** `goals` and `targets`, deleted with the account. A partial unique index allows one goal without an end date per person. A target keeps the figures it was worked out from, because weight changes later.
3. **Starting (R9).** `POST /goals` ends the current goal and saves the new one with its target from today, in one transaction that locks the person's row. A goal's end date is the first day it no longer applies.
4. **Refusals.** A cut below a BMI of 18.5 (R13), and starting without any weigh-in, are validation errors. Tracking-only people get 403 (R4).
5. **`GET /goal`:** the current goal and target, how it was worked out, all five goals with the target each would give, and past goals. Today links to it. Tracking-only people see neither.
6. **`docs/architecture.md`:** goals, targets and the start of the rules module exist.

## Tests that prove it

- `tests/Unit/Guidance/BodyFiguresTest.php`, `MacrosTest.php`, `StartingTargetTest.php`: formulas for both versions, each macro step with figures worked out by hand, every goal, and the floor across extreme body sizes.
- `tests/Feature/GoalTest.php`: starting each goal, switching, history, refusals, tracking-only, dates near midnight UTC, account deletion.

## Risks

- **Two requests at once** could start two goals. The row lock orders them, and the index refuses a second active goal if that ever fails.
