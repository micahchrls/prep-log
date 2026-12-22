# Rules set targets, not the coach

Fixed rules in code calculate every target and check-in suggestion, and the coach (an AI model) only explains them, answers questions and writes drafts. Calorie advice can harm people, so it has to be predictable, testable and held to the calorie floor, which a model's output can't guarantee. We gave up more flexible, conversational adjustments to get that.

## Considered options

- **The coach proposes targets and the person confirms them:** rejected because a confident wrong number is easy to accept, and tests can't cover what a model might suggest.
- **The coach proposes targets and rules validate them:** rejected because the rules would need to know the right answer anyway.

## Consequences

- The coach has no way to write targets or log entries. Its drafts become entries only when the person confirms them.
- New goal types need new rules, not a new prompt.
