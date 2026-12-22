# Plan: limit a cut to 30% below formula maintenance (#40)

Ticket: [#40](https://github.com/micahchrls/prep-log/issues/40). Evidence: [report, proposal 1](https://github.com/micahchrls/prep-log/blob/0c96651c46d81351b4eb9f51f439bac0afafb29c/docs/research/calculation-evidence.md#1-never-suggest-more-than-30-below-estimated-maintenance-safety). Spec: `intent/mvp/spec.md`, R12, R31 and R33.

## Acceptance criteria

- [ ] A cut started from own logs at the bottom of their allowed range gives at least 70% of formula maintenance: at least 1,501 kcal for a 30-year-old woman (165 cm, 62 kg, light)
- [ ] A normal 20% cut from the formula is unchanged
- [ ] On a cut, a check-in's "lower" stops at the limit for the ticket's three example people
- [ ] When 70% of the formula is below the calorie floor, the floor decides: 1,200 kcal for a 70-year-old woman (158 cm, 65 kg, mostly sitting)
- [ ] A target at the limit, within 25 kcal, gives "at floor" with the existing advice
- [ ] A target already below the limit is never lowered further and never changed automatically
- [ ] A raise keeps its normal size, even when the target is below the limit
- [ ] "How this was worked out" explains when the limit raised a starting target
- [ ] The coach still can't learn the formula version from a check-in at the limit
- [ ] New tests are in new files; only the four approved cases change
- [ ] `GLOSSARY.md` gains "Cut limit"

## Changes, in order

1. **`Rules::LARGEST_CUT`** (0.30), labelled as a judgement call.
2. **`BodyFigures`** gains `cutLimit()`, 70% of formula maintenance rounded up, and `lowestCalories(GoalType)`: the higher of that and the calorie floor on a cut, the floor on any other goal.
3. **`StartingTarget`** uses `lowestCalories()`. Its workings say which of the two raised a target.
4. **`CheckInRules::lower()`** uses `lowestCalories()`. `suggest()` keeps the plain floor, because a raise goes through it too and must not jump to the limit.
5. **"How this was worked out"** explains the limit.
6. **Spec and glossary**, as the ticket lists.

Setting a target by hand, accepting a waiting suggestion and changing body details keep using the calorie floor only.

## Decisions

- **Rounding.** The ticket says "rounded up", but two of its examples (1,715 and 2,136) are rounded to the nearest kcal. Rounding up gives 1,716 and 2,137. This follows the rule, so that a target is never under 70%.
- **One sentence at the limit.** The at-floor reason is the same whether the floor or the limit decided, and doesn't name the 30% rule. The coach reads it, and either would help to work out the formula version.

## Tests that prove it

- `tests/Unit/Guidance/CutLimitTest.php`: starting targets, each example person, both sides of the margin, targets below the limit, raises, and other goals.
- `tests/Feature/CutLimitTest.php`: starting from own logs, the saved workings, hand-set targets, a check-in through the routes, and the coach's text for both formula versions.

## Existing tests that change (approved in the ticket)

| Test                                                   | Old                      | New                      |
| :----------------------------------------------------- | :----------------------- | :----------------------- |
| `CheckInRulesTest`, "at most 250"                      | 153 g carbs (1,752 kcal) | 207 g carbs (1,968 kcal) |
| `CheckInRulesTest`, "26 above it"                      | 1,526 to 1,500–1,504     | 1,992 to 1,966–1,970     |
| `CheckInTest`, "saves a judged check-in…"              | 1,752 kcal, twice        | 1,968 kcal, twice        |
| `CoachChatTest`, "gives nothing away…", number checked | 1,500 and 1,200          | 1,659 and 1,496          |

What the old values proved (the 250 cap, and the floor's 25 kcal margin) moves to the new unit tests.

## Risks

- **The target itself depends on the formula version**, as it always has, and the coach is sent it. It isn't told how targets are worked out.
