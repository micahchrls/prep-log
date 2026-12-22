# Plan: check-in safety advice (#16)

Spec: `intent/mvp/spec.md`, R32, R33, R34 and R21; "Results" and "Recomp progress" under "Check-in rules".

## Changes, in order

1. **"Switch goal"** comes first in `CheckInRules`: on a cut whose last week is usable and gives a BMI below 18.5. It is saved, so it starts the 7-day wait. The screen still says the next one can be judged no earlier than 14 days after the goal started.
2. **At the floor on a cut,** the reasons add the two ways forward: accept a slower rate, or move to maintenance.
3. **"Review training"** on a recomp after 28 days, when weight is within 2% of the start and neither lifts nor waist improved. When one or both can't be compared, it says what to log.
4. **Fast-loss warning,** `FastLoss`, on the check-in screen at any time. It compares the last two weeks of all weigh-ins, not only those on this goal. It adds "eat up to your target" when last week's food was below the targets of those days.

No database change: results are stored as text, and a saved check-in's figures gain the waist.

## Tests that prove it

- `tests/Unit/Guidance/CheckInAdviceTest.php`: the order of results, each side of BMI 18.5, 28 days, 1 cm and 1% a week.
- `tests/Feature/CheckInAdviceTest.php`: the warning with too little data for a check-in and with weigh-ins from before the goal, the waist periods, a switch in the first 14 days, dates near midnight UTC.

## Risks

- **A warning that shows for everyone gets ignored.** It needs two usable weeks and a loss above 1%, as the spec says.
