# Plan: Trends and Check-in that say what they show (#51)

Ticket: [#51](https://github.com/micahchrls/prep-log/issues/51). Spec: R23, R24, R35, with R27 for tables.

## Acceptance criteria

- [x] The sentences are right for falling, rising and steady weight, for each date range, and when there is too little data. They don't call a direction good or bad
- [x] Every chart still has a table with the same values that a keyboard and a screen reader can reach (R27)
- [x] Weigh-ins can still be edited and deleted
- [x] An older check-in shows the target from its own time as the "before" figure, not today's target
- [x] Accept and Reject work as before, and accepted, rejected and expired decisions all show
- [x] Results without a suggestion, unjudged check-ins, safety warnings and the next check-in date still show
- [x] Both screens use the desktop width sensibly
- [x] Checked in the running app in light and dark, on phone and desktop widths
- [x] New tests cover these in new files. No existing test is edited without the owner's approval

## Changes, in order

1. **Tests** in `tests/Unit/Guidance/TrendSentencesTest.php`, `tests/Feature/TrendSentencesTest.php` and `tests/Feature/CheckInComparisonTest.php`.
2. **`app/Guidance/TrendSentences.php`** (new) writes the sentences. `TrendsController` sends them next to what it sends today.
3. **Trends:** each chart sits in a panel with its sentence as the heading and its table folded. Below 1024 pixels the week-by-week table is a list with the same columns.
4. **Check-in:** the result is the heading, then reasons, then "Now" and "Suggested" calories with the macros, then Reject and Accept.
5. **Spec:** R23, R24 and R35.

## Decisions

- **The weight sentence** compares the first and last 7-day averages in the chart, both rounded as shown, and names the weeks between them, not the range chosen. Under a week apart, it asks for more weigh-ins.
- **The calorie and protein sentences** are about the last seven full days, whatever the range. They say how many days were logged when some are missing, because the average leaves those out.
- **"Now" on a check-in** is the target saved with that check-in.

- **Figures used** folds away inside the result's own panel, so the suggestion can stand beside it on a wide screen.

## Risks

- **A folded table** could hide the only place to edit past weigh-ins, so its label says "Show and edit weigh-ins".
