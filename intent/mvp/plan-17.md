# Plan: accept or reject suggestions and keep a history (#17)

Spec: `intent/mvp/spec.md`, R35, R36, R5, R6, R9, R11, R12 and R21.

## Changes, in order

1. **`check_ins` gains `decision` and `decided_at`.** A decision is accepted, rejected or expired. Empty with a suggestion means it is waiting.
2. **`DecideSuggestion`** runs under the lock that goal and target changes use. It decides only a waiting suggestion, and accepting goes through `SetTarget`, dated today. It refuses a suggestion that is now below the calorie floor, which happens when the formula was changed after the check-in.
3. **Expiry** is one method on `Goal`, called where the change happens:

    | Trigger                                | Where                |
    | :------------------------------------- | :------------------- |
    | target set by hand, or raised to floor | `SetTarget`          |
    | new goal                               | `StartGoal`          |
    | tracking only                          | `ChangeHealthAnswer` |
    | next judged check-in                   | `RunCheckIn`         |

4. **Check-in screen:** accept and reject on the latest one, and a history of the others, from every goal, each with its result, reasons, figures, suggestion and decision.

## Tests that prove it

`tests/Feature/DecideSuggestionTest.php` (accept, reject, once only, each trigger, floor, other people, midnight UTC) and `tests/Feature/CheckInHistoryTest.php` (all goals, decisions, unchanged by later edits).

## Risks

- **A new way to change a target that skips `SetTarget`** would leave a suggestion waiting. All of today's go through it.
