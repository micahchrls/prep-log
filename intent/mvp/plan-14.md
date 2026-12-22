# Plan: run a check-in (#14)

Spec: `intent/mvp/spec.md`, R28, R29, R30, R31, R4, R12, R21 and R46; all of "Check-in rules" except the parts #16 adds.

## Changes, in order

1. **Rules module.** `CheckInRules::judge()` takes computed figures and returns a result, reasons and any suggested macros, in the spec's order. The figures come from `WeighInSeries` (weeks and rate, goal days only) and `LiftSeries` (falling and flat lifts). Numbers go in `Rules`. Percentages and kilograms are rounded to six decimals before each comparison, so a value exactly on a threshold isn't pushed over it.
2. **`check_ins` table:** goal, date, result, figures, reasons and suggested macros. It goes with the goal, so with the account.
3. **`RunCheckIn`** gathers the figures under the lock that goal and target changes use, rechecks the 7-day wait there, and saves only judged results.
4. **Check-in screen,** linked from Today and Goal: when the next one can be judged, the last result, and a run button. It isn't there for someone tracking only.

## Left for later tickets

#16 adds "switch goal", "review training", the fast-loss warning and the advice at the floor. #17 adds accepting, rejecting and the history.

## Tests that prove it

- `tests/Unit/Guidance/CheckInRulesTest.php`: every row of the goal rules on both sides of each threshold, sizes, floor, BMI, order of results.
- `tests/Unit/Guidance/LiftProgressTest.php`: falling lifts and improvement, with edges and missing weeks.
- `tests/Feature/CheckInTest.php`: timing, goal days only, each day's own target, saving or not, tracking-only, dates near midnight UTC, account deletion.

## Risks

- **These tests stay fixed for #15 to #17,** so none covers the three interim gaps, and new figures must be optional.
