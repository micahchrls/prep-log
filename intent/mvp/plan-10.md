# Plan: change targets, profile or health answer (#10)

Spec: `intent/mvp/spec.md`, R5, R6, R10, R11, R12, R21, R46 and "Own-data maintenance".

## Changes, in order

1. **Own-data maintenance (R10).** `App\Guidance\OwnMaintenance` takes daily calories, weigh-ins and the formula's result, and returns null without enough data. `WeighInSeries` gains the average of a usable week, which check-ins reuse. `StartingTarget` takes it in place of the formula's maintenance, and its workings say which was used.
2. **Setting a target.** `App\Actions\SetTarget` saves every later target of a goal, dated today. If the person has moved to an earlier timezone and the current target is dated tomorrow, it uses that date, so the newest target always wins.
3. **By hand (R11).** `POST /targets` with protein, carbs and fat. Calories follow from them, and a total below the calorie floor is refused. The form on the goal page shows the total while typing.
4. **Profile (R6).** `/settings/body` edits the details from set-up. If a new formula makes the current target too low, the macro rules raise it to the floor, in the same transaction.
5. **Health answer (R5).** The same page changes it. Becoming tracking-only ends the goal and keeps all logs. Starting a goal and setting targets check it again after taking the lock.
6. **`docs/architecture.md`:** setting targets by hand exists.

Undecided check-ins don't exist yet. #17 makes these changes expire them.

## Tests that prove it

- `tests/Unit/Guidance/OwnMaintenanceTest.php`: the formula, each missing condition, both limits.
- `tests/Feature/OwnMaintenanceGoalTest.php`: a goal started from logs or from the formula, and what the page says.
- `tests/Feature/SetTargetTest.php`: calories from grams, the floor, no goal, tracking-only, dates.
- `tests/Feature/BodySettingsTest.php`: edits leave targets alone, the raised floor, health answer both ways, under 18.

No tables are added, so #9's account deletion test still covers what this stores.

## Risks

- **A raised target is saved as set by hand,** because the person's own edit caused it and the spec lists no other source.
