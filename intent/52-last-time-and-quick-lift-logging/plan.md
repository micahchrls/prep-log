# Plan: last time's sets and quicker lift logging (#52)

Ticket: [#52](https://github.com/micahchrls/prep-log/issues/52). Spec: R17, R18, R19, R25, R27 and the new R48.

## Acceptance criteria

- [x] "Last time" is the most recent earlier day with that exercise. It never uses the chosen day, a later day or another person's sets
- [x] If last time had different sets, all of them show, and the form starts from the last one
- [x] An exercise with no history shows an empty form without an error
- [x] Bodyweight exercises read correctly, such as "Body weight + 10 kg × 6"
- [x] Plus and minus never go outside the allowed values, and each has a clear name for screen readers
- [x] Nothing is saved until **Add sets** is pressed
- [x] With no key lifts chosen, the screen explains how to choose them
- [x] The chart still has a table with the same values (R27)
- [x] Past days, editing and deleting sets, bodyweight exercises, the workout draft and its offer, choosing key lifts, and the exercise picker for the chart still work
- [x] Checked in the running app in light and dark, on phone and desktop widths
- [x] New tests cover these in new files. No existing test is edited without the owner's approval

## Changes, in order

1. **Tests** in `tests/Feature/LastTimeTest.php`, `tests/Feature/StrengthSentenceTest.php` and `tests/Unit/Guidance/StrengthSentenceTest.php`.
2. **`LiftsController`** also sends `lastTimes`: for every logged exercise, its latest day before the chosen one, found with one grouped query. It sends the strength sentence too. Every prop it sends today stays.
3. **`TrendSentences::strength()`** writes that sentence.
4. **Screen:** `lift-card` shows an exercise with its last time, its sets of the day, and the form behind **Log**. `number-stepper` holds a number with plus and minus. `set-form` starts from last time and can belong to one exercise. "Choose another exercise" opens a `form-sheet` with the full list.
5. **Shared pieces:** `day-picker` and `past-day-note` come out of Today's `food-card`, so Today and Lifts choose and show a day in the same way. `lift-day` goes, because the cards replace it. `strength-trend` and `key-lifts` move into panels.
6. **Spec:** R25 and R48.

## Decisions

- **Cards** show for key lifts and for any other exercise with sets on the chosen day, so that day's sets stay next to their form.
- **Equal sets in a row** read as "3 sets of 70.4 kg × 5".
- **The strength sentence** compares the latest best e1RM with the first one of the four weeks before it, or with the one before when there is none. Up to 1% apart counts as holding, the limit the check-in rules use.
- **Weight steps** are 2.5 kg, the smallest pair of plates in most gyms. Any other weight can be typed.
- **Editing a set** keeps its plain fields.

## Risks

- **Stale figures:** the form is rebuilt when the exercise or the day changes, so it can't keep another one's numbers.
- **A disabled button loses focus,** so at a limit plus and minus stay focusable and do nothing.
