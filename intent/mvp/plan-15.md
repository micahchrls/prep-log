# Plan: demo people for every goal (#15)

Spec: `intent/mvp/spec.md`, R47, and the seeder lines under "Implementation Decisions".

## Changes, in order

1. **`DemoSeeder`:** five people on a goal and one tracking only, each with 35 days of weigh-ins, food, lifts and measurements up to yesterday. The history is worked out from a few numbers per person, so it is the same every time. It throws outside local and testing before it writes anything.
2. **`DatabaseSeeder`** runs it first, so the refusal covers the whole command, and keeps the existing test user without failing when it is already there.

Running it again deletes the demo people and adds them again, so their history always ends yesterday. Nobody else is touched.

| Person        | History                                         | Check-in now |
| :------------ | :---------------------------------------------- | :----------- |
| Cut           | losing only 0.2% a week                         | lower        |
| Bulk          | gaining only 0.1% a week                        | raise        |
| Recomp        | steady weight, waist going down, lifts going up | keep         |
| Maintenance   | steady weight                                   | keep         |
| Strength      | gaining 0.15% a week, lifts going up            | keep         |
| Tracking only | logs without a goal                             | none         |

## Tests that prove it

`tests/Feature/DemoSeederTest.php`: who is created, a check-in run for each through the app with a raise, a lower and a keep among the results, running twice, and refusing in production.

## Risks

- **The recomp and cut must stay clear of #16's new results:** the recomp shows progress, and nobody is near a BMI of 18.5.
