# Plan: leave 14 days between check-ins (#42)

Ticket: [#42](https://github.com/micahchrls/prep-log/issues/42). Evidence: [report, proposal 3](https://github.com/micahchrls/prep-log/blob/0c96651c46d81351b4eb9f51f439bac0afafb29c/docs/research/calculation-evidence.md#3-leave-14-days-between-check-ins-not-7). Spec: `intent/mvp/spec.md`, R11, R21, R28 and R32.

## Acceptance criteria

- [ ] After a judged check-in or a target change, the next one is refused on day 13 and allowed on day 14, counted from whichever came later
- [ ] The screen shows that date meanwhile
- [ ] The first check-in can still be judged 14 days after the goal starts, and a "switch goal" result can still come sooner
- [ ] On day 1 of the wait, the BMI stop from #41 still shows
- [ ] The fast-loss warning shows during the wait
- [ ] After two weeks in a row of losing over 1%, it also suggests raising the target by hand, and links to the Goal screen. After one week, or with too few weigh-ins to compare both weeks, it doesn't
- [ ] Someone who ate below their target is told to eat up to it, not to raise it
- [ ] A week with 3 weigh-ins still counts, and the guidance asks for 5–7
- [ ] No text in the app still says check-ins are weekly
- [ ] Days follow the person's timezone, checked near midnight UTC
- [ ] Checked in the running app at a 375-pixel width
- [ ] New tests are in new files; only the nine approved cases change

## Changes, in order

1. **`Rules::CHECK_IN_INTERVAL_DAYS`** becomes 14.
2. **`FastLoss`** also takes the change of the week before, and says whether to suggest raising the target: both weeks over 1%, and not eating below the target.
3. **`CheckInController`** reads three weeks of weigh-ins instead of two, and suggests a raise only to someone with a goal, because a target can't be set without one.
4. **Check-in screen:** the advice, with a link to the Goal screen and no amount.
5. **Weigh-in guidance:** Today and the "more weigh-ins needed" reasons ask for 5 to 7 a week and still name the minimum of 3.
6. **Wording** on the home page and in `CLAUDE.md`, and the spec and glossary parts the ticket lists.

## Tests that prove it

- `tests/Unit/Guidance/FastLossTest.php`: each side of 1% for both weeks, unknown weeks, and eating below target.
- `tests/Feature/CheckInWaitTest.php`: days 13 and 14 after a check-in and after a target change, the date shown, both warnings during the wait, the weeks that count, and midnight UTC.

## Existing tests that change (approved in the ticket)

| Test                                                                            | Old              | New                             |
| :------------------------------------------------------------------------------ | :--------------- | :------------------------------ |
| `CheckInTest`, "saves a judged check-in…"                                       | next on 5 April  | 12 April                        |
| `CheckInTest`, "waits 7 days after the last judged check-in", "7 days ago"      | 22 March         | 15 March, "14 days ago"         |
| `CheckInTest`, "waits 7 days after a later target change", "changed 6 days ago" | next on 30 March | 6 April                         |
| `CheckInTest`, "waits 7 days after a later target change", "changed 7 days ago" | 22 March         | 15 March, "changed 14 days ago" |
| `CheckInTest`, "offers a check-in only once the wait is over", "7 days ago"     | 22 March         | 15 March, "14 days ago"         |
| `CheckInAdviceTest`, "suggests switching from an unsafe cut…"                   | next on 5 April  | 12 April                        |
| `CheckInAdviceTest`, "gives the 14-day date after an early switch"              | next on 8 April  | 12 April                        |
| `DecideSuggestionTest`, "applies an accepted suggestion from today"             | next on 7 April  | 14 April                        |
| `DecideSuggestionTest`, "expires a waiting suggestion", "the next judged…"      | 7 days later     | 14 days later                   |

## Risks

- **Every suggested raise waits longer too.** That is why the fast-loss warning now points to raising the target by hand.
- **"Keeps a suggestion waiting when a check-in can't be judged"** in `DecideSuggestionTest` travels 7 days, so the wait now refuses that check-in before it is judged. It still passes and isn't on the approved list, so it stays, and a new test covers it at 14 days.
