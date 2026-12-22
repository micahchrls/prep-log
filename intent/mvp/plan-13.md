# Plan: log measurements and see changes (#13)

Spec: `intent/mvp/spec.md`, R20, R26, R27, R21 and R46.

## Changes, in order

1. **`measurements` table:** one row per person and date with optional waist, chest, arm and thigh in cm. It goes with the account.
2. **Requests:** save, edit and delete, as weigh-ins work. At least one value is needed. Saving on a date that has a record replaces the whole record.
3. **Body screen:** for each measurement with data, the latest value, the change since the first, and a chart with its table; then every record with edit and delete.

## Tests that prove it

- `tests/Feature/MeasurementTest.php`: saving, replacing, limits, other people's records, dates near midnight UTC, account deletion.
- `tests/Feature/MeasurementTrendTest.php`: latest, change and points per measurement.

## Risks

- **Replacing drops values left empty.** The form says so.
