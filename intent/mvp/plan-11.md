# Plan: see today's progress and how closely targets are followed (#11)

Spec: `intent/mvp/spec.md`, R14, R22, R24, R4, R27 and R21; "Weeks", "Weekly rate" and "Off target" under Check-in rules.

## Changes, in order

1. **Rules module.** `WeighInSeries::weeklyRate()` follows the check-in definition, so Today and check-ins (#14) agree. `Macros::isMetBy()` is the "on target" rule. `TargetHistory` answers which target was in force on a date: the latest one effective by then, of the goal active that day, or none.
2. **Today (R22).** The 7-day average, the weekly rate, and the shown day's totals against that day's target. A missing figure says what to log.
3. **Trends (R14, R24, R27).** Calories and protein per day against each day's target, as two charts with tables, and a table with one row per week: average weight, weekly change, average calories and protein, days on target. Weeks without any of these are left out. Weeks end yesterday, as in check-ins.
4. **Tracking-only (R4).** The history is empty, so totals show without targets, also for past goals.
5. An unusable `range` in the address falls back to 4 weeks when it is a list too.

## Tests that prove it

- `tests/Unit/Guidance/WeeklyRateTest.php`, `OnTargetTest.php`, `TargetHistoryTest.php`: each rule with its edges.
- `tests/Feature/TodayProgressTest.php` and `IntakeTrendTest.php`: figures against logs, a target changed today, tracking-only, missing data, dates near midnight UTC.

## Risks

- **A mistyped year could make "all time" decades long.** Only days with food and weeks with something logged are listed, so the page stays small.
