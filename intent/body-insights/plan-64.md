# Plan: your numbers on Body (#64)

Spec: `intent/body-insights/spec.md`, B4 to B13 and B45. Photos gets its place in Body with #65.

## Changes, in order

1. **Tests** in `tests/Unit/Guidance/BodyNumbersTest.php` and `tests/Feature/BodyOverviewTest.php`.
2. **`app/Guidance`:** `IdealWeight`, `MuscularPotential` and `ExampleMacros` take figures and return figures. `BodyFigures::bmiCategory()` uses the limits the rules already have. The new numbers stay in these classes, so `Rules` keeps only what sets targets.
3. **`BodyController`:** `/body?part=` chooses Overview or Measurements. `trends` and `measurements` stay in every response, as they are today. The figures of Overview are sent only for Overview. For someone tracking only, its address gives 403.
4. **`BodyOverview`** gathers the figures for a person. The macro calories come from `StartingTarget`, with maintenance from own logs, as on Goal.
5. **Screens:** `link-tabs` comes out of the range picker on Trends and is used for both. `body-overview` shows four panels, and `measurements` holds what Body showed before.
6. **Spec and glossary.**

## Tests that prove it

- **Unit:** both rows of the spec's expected values, the limits of each category, heights at the edges, equal lean mass, the three splits, and no split below its calories.
- **Feature:** which weight is used, the existing texts at 18.4, 19 and 21, no cut below 18.5, calories equal to Goal's, a person tracking only, and no weigh-in.

## Risks

- **Someone tracking only sees a figure.** The server leaves the figures out and refuses the address, and a test searches the response for them.
- **Rounding below the floor.** Carbs take the rest and round up, as in the macro rules.
