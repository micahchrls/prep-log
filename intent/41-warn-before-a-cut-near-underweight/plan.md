# Plan: warn before a cut near underweight, and show the stop at once (#41)

Ticket: [#41](https://github.com/micahchrls/prep-log/issues/41). Evidence: [report, proposal 2](https://github.com/micahchrls/prep-log/blob/0c96651c46d81351b4eb9f51f439bac0afafb29c/docs/research/calculation-evidence.md#2-warn-before-a-cut-at-a-bmi-of-185-to-20-and-show-the-stop-at-once-safety). Spec: `intent/mvp/spec.md`, R13, R21, R22 and R33.

## Acceptance criteria

- [ ] The cut option shows the warning at exactly 18.5 and at 19.99, but not at 20. Below 18.5 it shows the refusal instead
- [ ] No other goal shows the warning
- [ ] A person can still start a cut after seeing the warning
- [ ] On a cut below 18.5, Today and Check-in both show the stop advice the day after a judged check-in, the day after a target change, and with only 1 weigh-in in the last 7 days
- [ ] The stop advice links to the Goal screen, and saves or changes nothing
- [ ] It disappears once the BMI is 18.5 or higher, or the goal is no longer a cut
- [ ] People who only track, and people on other goals, never see it
- [ ] The existing "switch goal" check-in result still works
- [ ] Days follow the person's timezone, checked near midnight UTC
- [ ] The cut-off of 20 is in `Rules.php`, labelled as a judgement call
- [ ] Checked in the running app at a 375-pixel width
- [ ] New tests are in new files, and no existing test changes

## Changes, in order

1. **`Rules::LOW_WEIGHT_BMI`** (20) and **`BodyFigures::isNearUnderweight()`**, rounded the way `isUnderweight()` is.
2. **`StartGoal::warning()`** beside `refusal()`. The Goal screen gets it with each option and shows it above the target. Nothing checks it when a goal starts.
3. **`User::shouldStopCut()`**: the active goal is a cut and `bodyFigures()` is underweight. Today and Check-in pass it to the screen as `stopCut`. Today leaves it out for someone tracking only, as it does the goal.
4. **`StopCutAlert`**, one component for both screens, linking to the Goal screen.
5. **`DecideSuggestion`** refuses to accept a "lower" while the person is underweight. Added after review: otherwise the stop advice could stand above an older suggestion to eat less, against R33.
6. **Spec**, as the ticket lists.

`CheckInRules` doesn't change, so the "switch goal" result works as before.

## Tests that prove it

`tests/Feature/UnderweightCutTest.php`, through the Goal, Today and Check-in screens.

## Risks

- **Two weights.** The stop uses the Goal screen's weight (7-day average with today, or the latest weigh-in), and a check-in uses the week up to yesterday. Near 18.5 one can show without the other for a day or so.
- **The wording is a draft** until a health professional has checked it, before anyone else is invited.
