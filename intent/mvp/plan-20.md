# Plan: turn a typed workout into a draft (#20)

Spec: `intent/mvp/spec.md`, R42, with R41, R43, R44, R37, R45 and R21 as for food drafts.

## Changes, in order

1. **`WorkoutDraftAgent`:** the instructions and output format. It sends the text, today's date and the names of the person's exercises. The model reports each weight in the unit the person used.
2. **`DraftWorkout`:** converts pounds to kg in code, so the arithmetic is exact, and matches exercises by name whatever the letter case. It then applies the rules of manual sets. It asks through `AskForDraft`, so access, limits and bad answers behave as for food.
3. **Routes:** one returns a draft as JSON and saves nothing. The other creates the new exercises and all sets together, or nothing.
4. **Lifts screen:** the text box and an editable draft. The parts it shares with the food draft move into one component.

A line names its exercise. If the name is in the person's list, that exercise is used. If not, it is new, and it is created once even when several lines use it.

`ExerciseList` finds a person's exercises by name for the draft, the saving and the existing form for new exercises.

## Tests that prove it

- `tests/Feature/WorkoutDraftTest.php`: matching, pounds, what is sent, failures, access, saving, new exercises, dates near midnight.

## Risks

- **A new exercise that already exists under another name.** The draft marks new exercises, and the person can pick one from their list instead.
