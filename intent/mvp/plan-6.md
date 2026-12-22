# Plan: finish set-up with adult and health screening (#6)

Spec: `intent/mvp/spec.md`, R2, R3, R4, R21 and R46.

## Changes, in order

1. **Dates (R21).** A `DateOnly` cast stores plain `Y-m-d`, so equality and unique checks work the same on SQLite and PostgreSQL. `Profile::today()` gives the date in the person's timezone, and every later ticket uses it.
2. **Data.** `profiles` (one per user) and `weigh_ins` (one per user and date), both deleted with the user by foreign key. Only `tracking_only` is stored from the health question.
3. **Set-up.** `GET /setup` shows the form and `POST /setup` saves the profile and today's weigh-in in one transaction. "Today" and the age check use the submitted timezone, because none is saved yet.
4. **Prompt (R2).** Middleware on the main screens answers with the same page plus `needsSetup`, and the layout shows the prompt in place of the page. Other requests that need a profile go to `/setup`. Controllers behind it can rely on a profile.
5. **Privacy.** `auth.user` is shared without its relations, so the profile never reaches every page by accident.
6. **`docs/architecture.md`:** the profile and weigh-in entities exist.

Limits the spec doesn't give: height 100 to 250 cm, date of birth from 1900. The weight limit is R15's 30 to 300 kg.

## Tests that prove it

`tests/Feature/SetupTest.php`: saving (R2), the prompt on every main screen (R2), under 18 and the day of the 18th birthday (R3), only the result stored (R4), near midnight UTC (R21), account deletion (R46), invalid values, repeat set-up, nothing private in shared data.

## Risks

- **New tables only,** so undoing is a rollback of two migrations.
- **People already signed up** see the prompt until they finish set-up, as R2 intends.
