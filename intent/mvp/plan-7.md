# Plan: log weigh-ins and see the weight trend (#7)

Spec: `intent/mvp/spec.md`, R15, R23, R27, R21 and R46.

## Changes, in order

1. **Averages.** `App\Guidance\WeighInSeries` takes dates and weights and returns the 7-day average for a date. It has no database access, so the rules module (#9, #14) can reuse it. The window is the seven days ending on that date.
2. **Logging (R15).** `POST /weigh-ins` saves a weigh-in and replaces one already on that date. `PUT` and `DELETE /weigh-ins/{id}` go through the person's own records, so anyone else's is not found. Moving a weigh-in onto a date that has one replaces that one too.
3. **Dates (R21).** `LogValidationRules` holds the date rule every log uses: today or earlier in the person's timezone, from 1900.
4. **Trend (R23).** `GET /trends?range=4w|12w|all`, 4 weeks by default. Each weigh-in in the range carries the 7-day average for its date, using earlier weigh-ins that fall outside the range.
5. **Charts (R27).** Adds `recharts` and `react-is`, and nothing else. `ChartFigure` pairs a chart, hidden from screen readers, with a visible table of the same values. Later charts reuse it. In this one the table also holds Edit and Delete.
6. **Today** gets the weigh-in form.
7. **`docs/architecture.md`:** weigh-in logging and Recharts exist.

## Tests that prove it

- `tests/Unit/Guidance/WeighInSeriesTest.php`: window edges, gaps, no data.
- `tests/Feature/WeighInTest.php` (R15, R21): add, replace, edit, move, delete, limits, future dates near midnight UTC, someone else's record.
- `tests/Feature/WeightTrendTest.php` (R23): each range, averages at the start of a range, no weigh-ins.

Account deletion (R46) for weigh-ins is already covered by `SetupTest`.

## Risks

- **Moving a weigh-in deletes the one on the target date.** It follows R15's "a second weigh-in for a date replaces the first". The edit dialog says so.
- **Recharts adds about 100 kB gzipped,** loaded only on pages with charts.
