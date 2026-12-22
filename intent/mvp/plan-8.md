# Plan: log food entries and daily totals (#8)

Spec: `intent/mvp/spec.md`, R16, R21 and R46.

## Changes, in order

1. **Data.** `food_entries`: date, name, calories, protein, carbs, fat, whether estimated. Deleted with the account.
2. **Logging (R16).** `POST /food-entries`, and `PUT` and `DELETE /food-entries/{id}` through the person's own records. The date rule is the one weigh-ins use (R21). A name and all four figures are required, because a blank one would silently lower the day's total.
3. **Today.** `GET /dashboard?date=` picks the day whose food is shown, today by default. An unusable or future date falls back to today. The page gets that day's entries and totals, added up from the entries on each request.
4. **UI.** A date picker, the totals, the entries with Edit and Delete, and a form that adds to the day on screen.
5. **`docs/architecture.md`:** food logging exists.

## Tests that prove it

- `tests/Feature/FoodEntryTest.php`: add, edit, move, delete, estimates, limits, future dates near midnight UTC, someone else's record, account deletion.
- `tests/Feature/FoodDayTest.php`: totals for a day, other days and people left out, choosing a day, today near midnight UTC.

## Risks

- **Decimals can add up wrongly** (0.1 + 0.2). Figures have one decimal at most, and totals are rounded to one.
