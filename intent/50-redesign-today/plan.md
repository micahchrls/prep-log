# Plan: Today around calories, weight and the next check-in (#50)

Ticket: [#50](https://github.com/micahchrls/prep-log/issues/50). Spec: R22, with R27 for the chart's table.

## Acceptance criteria

- [x] At 375 × 812 pixels, with no warnings, calories, the target and **Log food** are visible without scrolling
- [x] The check-in card shows each state correctly, and links to Check-in
- [x] Going over a target shows how far over in neutral words and colours
- [x] With nothing logged, the target and **Log food** still show. With too few weigh-ins, the card says what to log
- [x] Without a goal, Today offers "Choose a goal". Tracking-only people see totals without targets, a goal or a check-in
- [x] After saving, the sheet closes and the figures update. An error keeps the sheet open with what was typed
- [x] Sheets work by keyboard and screen reader: focus moves in, Escape closes, and focus returns to the button
- [x] The chart has a text table with the same values (R27)
- [x] Past days, edit and delete, estimates, the coach's draft and offer, and weigh-ins for a past date still work
- [x] Checked in the running app in light and dark, on phone and desktop widths
- [x] New tests cover these in new files. No existing test is edited without the owner's approval

## Changes, in order

1. **Tests** in `tests/Feature/TodayCardsTest.php` and `tests/Unit/Guidance/WeightPaceTest.php` fail first.
2. **`app/Guidance/WeightPace.php`** (new) writes the pace line from the weekly rate and the goal, with the numbers in `Rules`.
3. **`TodayController`** also sends the pace line, four weeks of weigh-ins for the chart, the check-in's state, and how much is left or over. Every prop it sends today stays. `User::weightPoints()` holds the chart query that was private to `TrendsController`.
4. **Screen:** `panel`, `form-sheet`, `check-in-card`, `weight-card`, `food-card` and `food-entries` replace the stack of forms. The forms themselves don't change, except that saving a coach draft also closes the sheet.
5. **Spec:** R22.

## Decisions

- **Ready** means today has reached the day the next check-in can be judged. A suggestion that waits for a decision comes first.
- **Logging a past weigh-in after today's:** the sheet saves by date, as the form did before, so choosing another date adds or replaces that day and leaves today's alone.
- **A tap outside a sheet doesn't close it,** so a stray tap can't lose typed food or a coach draft. Escape and Close do.
- **On a past day** only the food card and the entries change.

- **While someone is underweight,** the pace line leaves out the aim of a cut, and the check-in card doesn't name a lower target, which the app would refuse to accept.

## Risks

- **Turning the phone** changes the width. The layout is chosen when the sheet opens, so typed values stay.
- **Focus:** the button that opens a sheet stays on the page after saving, so focus has a place to return to.
