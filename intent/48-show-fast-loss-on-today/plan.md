# Plan: show the fast weight loss warning on Today (#48)

Ticket: [#48](https://github.com/micahchrls/prep-log/issues/48). Spec: `intent/mvp/spec.md`, R21, R22, R32 and "Check-in rules".

## Acceptance criteria

- [ ] Losing over 1% in the last week shows the warning on Today and on Check-in, with the same figures
- [ ] Losing exactly 1%, or having too few weigh-ins, shows it on neither
- [ ] It shows on Today during the 14-day check-in wait
- [ ] "Eat up to your target" and "consider a higher target" appear under the same conditions as on Check-in
- [ ] Someone without a goal sees the warning, without the advice to raise a target
- [ ] When the BMI stop advice also applies, both show, with the stop advice first
- [ ] The warning can't be dismissed
- [ ] Today stays as it is now for tracking-only people
- [ ] Days follow the person's timezone, checked near midnight UTC (R21)
- [ ] Checked in the running app at a 375-pixel width
- [ ] New tests cover these in new files. No existing test is edited without the owner's approval

## Changes, in order

1. **`tests/Feature/FastLossOnTodayTest.php`** fails first. **`tests/Support/LoggedPerson.php`** builds the people it needs, because the helpers in existing tests are global functions of those files.
2. **`User::fastLossWarning()`**, next to `shouldStopCut()`, takes over `CheckInController::fastLoss()` unchanged. `CheckInController` and `TodayController` both send its result. Today leaves it out for tracking-only people, as it does `stopCut`.
3. **`fast-loss-alert.tsx`** takes over the warning from `check-in.tsx` unchanged. Both screens show it right below `StopCutAlert`.
4. **Spec:** R22, R32 and the "Check-in rules" paragraph that says where the warning shows.

`app/Guidance` doesn't change.

## Risks

- **A past day on Today** (`?date=`) could change the warning. It always reads the real today, and a test covers it.
- **Tracking-only people** still never see it. Whether they should is the ticket's open question.
