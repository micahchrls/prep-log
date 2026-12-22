# Intent: Track any fitness goal and know each week whether to change what I eat

Author: micahchrls. Date: 2026-12-22. Status: approved.

## Problem

Someone working toward a fitness goal has to record weight, food and lifts, then judge for themselves whether the plan is working and what to change. Day-to-day weight swings make that easy to get wrong.

A single-user prototype already does this for one person on a cut. It can't serve anyone else: it has no accounts, it has one person's details built in, and it treats gaining weight as failing, so on a bulk it would advise eating less. It also has no calorie floor. We have no evidence from other users yet; the need comes from the author's own use.

## Proposed outcome

- A person picks a goal (cut, bulk, recomp, maintenance or strength) and gets starting targets that suit it.
- They log weigh-ins, food entries, lifts and measurements in a few taps on a phone-sized screen, and see trends instead of daily noise.
- Every 7 days a check-in says whether they're on track for that goal, explains why, and may suggest a target change, which they accept or reject.
- They can ask the coach about their own data, or type what they ate or lifted and confirm the draft it returns.
- When the logs can't support a change, the check-in says what's missing instead of guessing.

The MVP succeeds if a person can go from sign-up to an accepted or rejected check-in on each of the five goals, and every suggestion respects the safety limits below.

## Affected users and systems

- **People:** adults the owner has added to an allowed-email list. Tracking-only people can log and draft entries, but get no goal, targets, check-ins or chat.
- **Systems:** this app, including its sign-up and dashboard, and Anthropic's API, which is new.

## Constraints

- Rules set targets; the coach never does ([ADR 0001](../../docs/adr/0001-rules-set-targets-not-the-coach.md)).
- No target goes below the calorie floor: 1,200 kcal (female formula) or 1,500 kcal (male formula). Below a BMI of 18.5, no cut can start and no check-in suggests fewer calories.
- The coach gives no diagnosis or drug advice, and doesn't support eating below the floor, purging or dehydration.
- Each person sees only their own data. Deleting an account deletes all of it.
- The coach is off until a person agrees to share data. It never receives their name, email or health screening answer. Only the screening result is stored, not the reason.
- AI spending stops at $10 a month in total and 30 requests per person per day. Everything except the coach works without AI.
- Existing tests stay unchanged, and the build makes no paid AI calls.
- The repository is public, so no personal health data goes in it.

## Out of scope

- Hosting: the MVP runs locally, and deployment is the first follow-up. Until then, logging from a phone away from home isn't possible.
- Progress photos, voice input, sleep, steps, energy and hunger.
- Pounds and inches, a food database, barcode scanning, and MyFitnessPal or Apple Health sync.
- Training programmes, diet breaks, reminders, data export, social features and offline use.

## Open questions

None that block the spec. Two assumptions to check in use:

- The ±2% weight range, the strength goal's rates and the starting calorie percentages are judgement calls, not published figures.
- The calorie floors come from summaries of the 2013 US obesity guideline, not its full text.
