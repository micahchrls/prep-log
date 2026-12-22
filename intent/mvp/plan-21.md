# Plan: ask the coach about your logs (#21)

Spec: `intent/mvp/spec.md`, R38, R39, R40, R46, with R37, R44 and R45 as for drafts; "Coach" settings, limits and "Sent for chat".

## Changes, in order

1. **`coach_messages` table:** person, role, text. It is deleted with the person.
2. **`CoachContext`:** the text about the person that is sent. It is the only place that chooses what the coach sees.
3. **`CoachAgent`:** the instructions with every coach limit, the context and the last 20 messages. It has no tools.
4. **`AskCoach`:** checks access and reserves the cost before the response starts, then passes the answer on piece by piece. The exchange is saved only after a normal finish.
5. **Routes:** ask, and clear the conversation. Someone tracking only gets a 403 when asking.
6. **Coach screen:** the conversation, the question box and a button that clears it.
7. **PHP's time limit:** raised for answers and for drafts, because PHP stopped slow ones after 30 seconds.
8. **Consent text:** names today's date, which is sent with each question.

## The stream

Each line is one JSON object: `text` with a piece of the answer, then `done` or `failed` with a message. A stream that ends without either counts as interrupted. The browser then drops the partial answer and leaves the question in the box.

## One thing the data list doesn't show

A check-in at the calorie floor gives the floor as its reason. The floor differs by formula version, which must never be sent, so that figure is left out.

## Tests that prove it

- `tests/Feature/CoachChatTest.php`: the stream, what is sent, limits in the instructions, failures, access, saving and clearing.
- `tests/Feature/DeleteEverythingTest.php`: an account with every kind of record leaves nothing but unlinked AI costs.
- `tests/Support/FakeClaudeStream.php` fakes Anthropic's streamed response.
- `tests/Feature/CoachTimeLimitTest.php`: PHP's own time limit doesn't cut off a slow answer or draft. In the running app it did, after 30 seconds.

## Risks

- **A closed browser tab.** PHP stops at the next write, so nothing is saved and the reserved cost stays. That overstates spending, never understates it.
