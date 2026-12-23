# Spec: Prep Log MVP

From: `intent/mvp/intent.md`. Status: approved.

## Problem Statement

A person working toward a fitness goal records weight, food and lifts, then has to judge for themselves whether the plan is working and what to change. Daily weight swings make that easy to get wrong. The existing prototype only suits its author, only understands a cut, and has no calorie floor.

## Solution

A phone-first web app where a person sets one goal, gets starting targets, and logs weigh-ins, food entries, lifts and measurements. At most every 14 days, a check-in applies fixed rules for that goal and may suggest a target change, which the person accepts or rejects. A coach answers questions from their logs and turns typed text into drafts they confirm.

## Requirements

"Person" means a signed-in user. Rules, formulas and limits named here are defined under Implementation Decisions. R12, R21, R27 and R46 apply across the app: every ticket that adds a target, date, chart or table of personal data repeats them as acceptance criteria. "Only my own" means another person's record returns not found.

### Access and set-up

R1. As the owner, I want only emails on an allowed list to register, so that strangers can't use the app or its AI budget. Done when: a listed email registers in any letter case, an unlisted one gets a validation error and no account, and an empty list lets nobody register.

R2. As a new person, I want to enter my date of birth, height, weight, formula version, activity level and timezone, so that my targets fit me. Done when: valid details are saved, the weight becomes today's weigh-in, and until then every main screen shows a prompt to finish set-up instead of redirecting.

R3. As the owner, I want adults only, so that nobody under 18 gets calorie advice. Done when: a date of birth under 18 is refused with an explanation and no profile is saved.

R4. As a person whose health makes general formulas unsafe, I want to answer one combined question, so that I can log safely without saying why. Done when: the question asks whether I am pregnant or breastfeeding, have ever had an eating disorder, or have a condition that affects my diet; "yes" makes me tracking-only, only that result is stored, and I see no goal, targets or check-ins and can't create them.

R5. As a person, I want to change my health answer later, so that the app follows my situation. Done when: becoming tracking-only ends my active goal, expires any undecided check-in and keeps my logs; changing back lets me start a new goal.

R6. As a person, I want to edit my profile details, so that future calculations stay right. Done when: changes apply to the next goal without altering current targets, except that a target below a newly applicable calorie floor is raised to that floor.

R7. As a person, I want phone-first navigation with Today, Trends, Lifts, Body and Coach, so that I can log quickly. Done when: the five screens are one tap away on a 375-pixel-wide screen and in the sidebar on a wide one, starter-kit links are gone, and the home page introduces Prep Log with links to sign in and register.

### Goals and targets

R8. As a person, I want to start a cut, bulk, recomp, maintenance or strength goal, so that my targets suit it. Done when: each goal produces the calories, protein, carbs and fat its formulas give, and shows how they were worked out.

R9. As a person, I want one active goal and a history of past ones, so that my progress has context. Done when: starting a goal ends the current one, expires any undecided check-in, and lists past goals with their dates.

R10. As a person switching goals, I want maintenance calories worked out from my own logs when there is enough data, so that new targets are more accurate. Done when: enough data uses the own-data formula, anything less uses the standard one, and the screen says which was used.

R11. As a person, I want to set targets by hand, so that I stay in control. Done when: I enter protein, carbs and fat, calories are calculated from them, a total below the calorie floor is refused, and the 14-day wait restarts.

R12. As a person, I want no target below the calorie floor from any source, so that the app never advises an unsafe intake. Done when: starting, check-in and hand-set targets all respect it.

R13. As a person with a BMI below 18.5, I want the app not to offer a cut, so that it doesn't push me further. Done when: starting a cut is refused with an explanation, using the 7-day average and my height. From 18.5 up to, but not including, 20, the cut option shows a warning that suggests maintenance, recomp or strength, and I can still start the cut.

R14. As a person, I want past days judged against the target I had then, so that history stays fair. Done when: changing a target today leaves earlier days' comparisons unchanged.

### Logging

R15. As a person, I want to add, edit and delete one weigh-in per day in kg, so that I have a trend. Done when: a second weigh-in for a date replaces the first, future dates and values outside 30–300 kg are refused, and I can reach only my own.

R16. As a person, I want to add, edit and delete food entries, so that my day's totals are right. Done when: totals always equal the sum of that date's entries, pasted totals can be one entry, future dates are refused, and I can reach only my own.

R17. As a person, I want to log sets of an exercise with weight, reps and optional RPE, so that I can follow my lifts. Done when: I can add several equal sets at once, edit or delete each one, use any past date, and reach only my own.

R48. As a person, I want to see what I lifted last time and start from it, so that I don't have to remember or retype it. Done when: each key lift, and each other exercise I did that day, shows every set of its latest day before the chosen one, the form starts from the last of those sets with RPE empty, plus and minus change weight, reps and equal sets within the allowed values, and nothing is saved until I add the sets.

R18. As a person, I want a starter list of exercises plus my own, so that I can log anything. Done when: I can add an exercise and mark it as bodyweight, duplicate names are refused in any letter case, and nobody else sees mine.

R19. As a person, I want to choose up to six key lifts, so that strength is judged on what matters to me. Done when: a seventh is refused.

R20. As a person, I want to record waist, chest, arm and thigh in cm, so that I can see changes weight hides. Done when: at least one value is required, a second record for a date replaces the first, future dates are refused, and I can reach only my own.

R21. As a person, I want dates to follow my timezone, so that late entries land on the right day. Done when: near midnight UTC, "today" matches my timezone for logging, targets and check-ins.

### Seeing progress

R22. As a person, I want Today to show my calories and macros against their targets, my 7-day average with a small four-week chart, how my weekly rate compares with my goal, what my check-in needs next, and today's entries, so that I know where I stand. Done when: each figure matches the logs, and missing data shows what to log instead of a zero. One line puts the weekly rate next to the change the goal aims for, without judging it, and leaves that aim out while the advice to stop a cut shows. The check-in shows a suggestion that waits for a decision, or else that it is ready, or else the first day the next one can be judged. Calories over the target are stated without praise or alarm. Above everything else it shows the advice to switch, on a cut with a BMI below 18.5 (R33), and below that the fast-loss warning (R32), whichever day's food is shown.

R23. As a person, I want weight trends over 4 weeks, 12 weeks or all time, so that I can see past daily noise. Done when: weigh-ins appear as dots and the 7-day average as a line for the chosen range. One sentence says how the average changed between the first and the last weigh-in shown and over how many weeks, or asks for more weigh-ins when they span less than a week. It never calls a direction good or bad.

R24. As a person, I want calories and protein charted against the target of each day, and a week-by-week table, so that I can see how closely I follow my targets. Done when: the table shows average weight, weekly change, average calories and protein, and days on target. Each chart starts with last week's average in a sentence, which says how many days were logged when some are missing.

R25. As a person, I want e1RM trends for each exercise, so that I can see strength change. Done when: the best e1RM per date is charted, and sets over 12 reps appear in the log but not the chart. One sentence says whether the exercise is holding, up or down over the four weeks up to its last date, or since the date before after a longer break. Up to 1% apart counts as holding.

R26. As a person, I want measurement trends, so that I can see change over time. Done when: each measurement shows its latest value, its change since the first, and a chart.

R27. As a person using a screen reader or keyboard, I want chart data as a table, so that I can read it. Done when: every chart has a text table with the same values.

### Check-ins

R28. As a person with a goal, I want a judged check-in at most every 14 days, so that changes come at a steady pace. Done when: the first can be judged 14 days after the goal starts (a "switch goal" result can come sooner), the next 14 days after the later of the last judged check-in and the last target change, and the screen shows that date meanwhile.

R29. As a person, I want a check-in to change calories only when the evidence supports it, so that I don't react to noise. Done when: each unmet condition gives no change, names what is missing, isn't saved, and lets me try again any day.

R30. As a person, I want check-in rules that fit my goal, so that gaining on a bulk isn't treated as failure. Done when: every row of the goal rules table produces its stated result.

R31. As a person, I want changes sized to the gap, so that corrections are proportionate. Done when: suggested calories and macros match the sizing and macro rules, limited by the calorie floor and, on a cut, by the cut limit.

R32. As a person losing weight quickly, I want a warning whatever my goal, so that I don't undereat unnoticed. Done when: losing over 1% a week shows the same warning on Today and Check-in on any day, even when no change is allowed. It can't be dismissed, and it tells me to eat up to my target if I'm below it. After two weeks in a row of losing over 1%, when I'm not below my target, it also suggests raising the target by hand on the Goal screen, without naming an amount.

R33. As a person on a cut who can't safely eat less, I want another option, so that I'm not stuck. Done when: at the lowest target for a cut (the calorie floor or the cut limit, whichever is higher), a check-in advises accepting a slower rate or moving to maintenance, without changing any setting; below a BMI of 18.5 it suggests switching to maintenance, and no goal suggests fewer calories or lets me accept fewer that were suggested earlier. On a cut, Today and Check-in show that advice to switch on any day, without a check-in and with any number of weigh-ins, and it changes nothing by itself.

R34. As a person on a recomp, I want to know when neither my waist nor my lifts improve, so that I can rethink. Done when: with weight on track and no progress after 28 days, calories stay and the check-in suggests reviewing training or changing goal, or says what to log.

R35. As a person, I want to accept or reject a suggestion, so that nothing changes without me. Done when: accepting applies the target from today, rejecting leaves it, each can happen once, the suggested calories stand next to the target the check-in judged, also on earlier check-ins, and a suggestion expires when the target or goal changes or the next judged check-in is saved.

R36. As a person, I want a check-in history with reasons, so that I can see why targets changed. Done when: each judged one keeps its figures, result, reasons and my decision, and later log edits don't alter it.

### Coach

R37. As a person, I want the coach off until I agree to share data, so that nothing is sent without my consent. Done when: the consent screen says what is sent, to whom and for how long it is kept; no AI request is made before I agree; and I can withdraw consent.

R38. As a person, I want to ask questions about my own logs, so that I understand my progress. Done when: the answer appears as it is written, a cut-off or refused answer is replaced by a clear message, and the request contains only the data listed under Coach.

R39. As a person, I want one saved conversation I can clear, so that I can pick it up later. Done when: completed exchanges reload, clearing deletes them all, and a failed answer keeps my question in the box without saving it.

R40. As a person, I want the coach to stay within safe limits, so that it can't harm me. Done when: its instructions contain every coach limit, it has no tools or way to write data, and tracking-only people are refused chat by the server.

R41. As a person, I want typed food turned into a draft, so that logging is quick. Done when: I can edit or remove lines, pick the date and save; AI figures are marked as estimates in the draft and the log; and nothing is saved before I confirm.

R42. As a person, I want a typed workout turned into a draft, so that logging is quick. Done when: it works as in R41, known exercises are matched, pounds are converted to kg, and new exercises are created only when I confirm.

R43. As a person, I want bad AI output rejected, so that I never save nonsense. Done when: incomplete, refused or invalid output shows a clear message, keeps my text and creates no draft.

R44. As the owner, I want AI use to stop at $10 a month in total and 30 requests per person per day, so that cost is bounded. Done when: a request that could pass either limit is refused before it is sent, says when it resets, and everything else still works.

R45. As the owner, I want the app to work without an API key, so that AI stays optional. Done when: with no key, the coach says it isn't set up and no AI request is attempted.

### Data

R46. As a person, I want deleting my account to delete my data, so that I can leave cleanly. Done when: no profile, goal, target, log, check-in or message of mine remains, and past AI cost records can't be linked to me.

R47. As the owner, I want demo people for local use, so that every goal can be checked without waiting weeks. Done when: seeding a local database creates one person per goal and one tracking-only person, with enough history for a check-in, and between them the results include a raise, a lower and no change.

## Implementation Decisions

### Dependencies

These are the only additions; the build may not add others.

| Package           | Purpose                                                      |
| :---------------- | :----------------------------------------------------------- |
| `laravel/ai` ^1.7 | Calls Anthropic, structured output, streaming and test fakes |
| `recharts` ^3.11  | Charts                                                       |
| `react-is` ^19    | Peer dependency of Recharts, matched to React 19             |

Everything else uses the starter kit's components and native HTML elements, such as text areas and date inputs. The browser reads the coach's stream with plain `fetch`.

### Data model

- **Profile** (one per user): date of birth, height, formula version (male or female), activity level, timezone, tracking-only, coach consent time.
- **Goal:** type, start date, end date, starting weight. At most one has no end date.
- **Target:** belongs to a goal; calories, protein, carbs, fat, effective date, source (start, check-in or by hand). The latest one effective on a date applies to that date.
- **Check-in:** belongs to a goal; date, result, figures used, reasons, suggested target, decision and decision time.
- **Weigh-in** and **measurement:** one per person per date.
- **Food entry:** date, name, calories, protein, carbs, fat, whether estimated.
- **Exercise:** name, whether bodyweight, owner (empty for the starter list, below). **Key lift:** links a person to an exercise.
- **Set:** exercise, date, weight, reps, optional RPE from 1 to 10 in half steps.
- **Coach message:** role and text. The app uses its own table, not the package's conversation tables, because those don't delete with the user. The package's conversation migrations aren't published.
- **AI request:** person (cleared on account deletion), kind, model, tokens, cost, status, time. It holds no message text.

Averages, rates, e1RM and totals are calculated from logs, never stored, except in a check-in's saved figures. Database features must work on both PostgreSQL and SQLite.

### Starting targets

Maintenance calories = resting calories × activity level, where resting calories (Mifflin-St Jeor) = 10 × kg + 6.25 × cm − 5 × age, then + 5 (male) or − 161 (female). Activity levels are 1.4 mostly sitting, 1.6 light, 1.8 active and 2.0 very active. Weight is the 7-day average, or the latest weigh-in if there is none in that window.

| Goal        | Calories | Protein per kg | Intended change               | Aim     |
| :---------- | :------- | :------------- | :---------------------------- | :------ |
| Cut         | −20%     | 2.0 g          | −0.5% to −1.0% a week         | −0.75%  |
| Bulk        | +10%     | 1.6 g          | +0.25% to +0.5% a week        | +0.375% |
| Recomp      | 0%       | 2.0 g          | within ±2% of starting weight | none    |
| Maintenance | 0%       | 1.6 g          | within ±2% of starting weight | none    |
| Strength    | +5%      | 1.6 g          | 0% to +0.25% a week           | +0.125% |

- **Reference weight** for protein is actual weight, or the weight at BMI 30 if lower.
- **Fat** starts at 25% of calories.
- **Calorie floor:** 1,200 (female formula) or 1,500 (male formula).
- **Cut limit:** 70% of maintenance calories by the formula above, at the current weight and activity level, rounded up to a whole kcal. The formula counts even when maintenance came from own data. Prep Log sets no target on a cut below the higher of this and the calorie floor. That covers a new cut and a check-in's "lower". A target set by hand may still go down to the calorie floor.

**Own-data maintenance** (R10) uses the 14 days ending yesterday. It needs calories on at least 10 days and 3 weigh-ins in each week. It equals average logged calories minus (this week's average weight − last week's) × 7,700 ÷ 7, kept within 20% of the formula result.

### Macro rules

Every calculated target goes through the same steps. Protein and fat start at the current grams, or the starting values for a new goal, and carbs take the rest.

1. If carbs fall below 100 g, lower fat until carbs reach 100 g, but not below 20% of calories.
2. If carbs are still below 100 g, lower protein the same way, but not below 1.6 g per kg of reference weight.
3. Carbs take whatever remains.
4. Round to whole grams, with carbs rounded up. Calories are then 4 × protein + 4 × carbs + 9 × fat, so a target never lands under the floor.

Fat or protein already below its minimum, because it was set by hand, isn't changed. Raises go to carbs.

### Check-in rules

**Weeks** are 7-day windows ending yesterday in the person's timezone: W1 is the latest, then W2, W3 and W4. Only days on the current goal count. A week needs 3 weigh-ins to be used.

**Weekly rate** is (W1 − W3) ÷ W3 ÷ 2 when W1, W2 and W3 are all usable, otherwise (W1 − W2) ÷ W2, as a percentage of average weight.

**Results**, in order. The first that applies wins.

| Result                   | When                                                                                                       | Saved |
| :----------------------- | :--------------------------------------------------------------------------------------------------------- | :---- |
| Switch goal              | On a cut, W1 is usable and gives a BMI below 18.5                                                          | Yes   |
| Too early                | Fewer than 14 days on this goal                                                                            | No    |
| Needs data               | W1 or W2 isn't usable                                                                                      | No    |
| Off target               | On fewer than 6 days of W1, calories are within 10% of that day's target and protein is at least 90% of it | No    |
| Raise, lower or at floor | The goal rules say so                                                                                      | Yes   |
| Review training          | On a recomp for 28 days or more, with weight on track and no progress                                      | Yes   |
| Keep                     | Nothing else applies                                                                                       | Yes   |

Saved results are the judged check-ins that start the 14-day wait. The fast-loss warning (R32) is separate: Today and Check-in show it at any time, whatever the result, except to tracking-only people. It uses W1 and W2 even if they began before this goal. Two weeks in a row means that W1 is more than 1% below W2 and W2 more than 1% below W3, each with 3 weigh-ins. Without food logged last week, nothing shows that the person ate below their target, so the advice to raise it still shows. The app asks for 5 to 7 weigh-ins a week, and 3 stays the minimum. The advice to stop a cut below a BMI of 18.5 is separate too: Today and Check-in show it on any day, by the same weight as the Goal screen. It needs no check-in and isn't saved, so "switch goal" stays a result of its own.

**Goal rules.** Weight decides first, and lifts count only when weight is on track.

| Goal                | Raise                                                 | Lower                                                 | Otherwise |
| :------------------ | :---------------------------------------------------- | :---------------------------------------------------- | :-------- |
| Cut                 | Rate below −1.0%, or 2 or more falling lifts          | Rate above −0.5%                                      | Keep      |
| Bulk                | Rate below +0.25%                                     | Rate above +0.5%                                      | Keep      |
| Recomp, maintenance | W1 over 2% below starting weight and rate not above 0 | W1 over 2% above starting weight and rate not below 0 | Keep      |
| Strength            | Rate below −0.25%, or flat lifts                      | Rate above +0.25%                                     | Keep      |

**Size of change:**

- Rate-based: |aim − rate| × W1 × 7,700 ÷ 7, rounded to 25 kcal and kept within 100–250.
- Lift-based, recomp and maintenance: 100 kcal.
- A lower stops at the floor, or on a cut at the cut limit if that is higher. A target within 25 kcal of that lowest one, or below it, counts as at the floor. A raise from below the cut limit keeps its normal size.
- At the floor, a "lower" becomes "at floor". Below a BMI of 18.5, it becomes "keep".

**Lifts:**

- e1RM = weight × (1 + reps ÷ 30) for 2–12 reps; one rep counts as its own weight. A bodyweight exercise adds the latest 7-day average on or before that date.
- Falling lift: W1's best is more than 1% below W2's, and W2's more than 1% below W3's. All three weeks need sets.
- Flat lifts: no key lift's best in W1–W2 is more than 1% above its best in W3–W4. Only key lifts with sets in both periods count. With none, the rule is skipped. It needs 28 days on the goal.
- Recomp progress: a key lift is up by that same measure, or the latest waist in W1–W2 is at least 1 cm below the latest in W3–W4.

The rules live in one module that takes figures and returns a result, with no database or AI access ([ADR 0001](../../docs/adr/0001-rules-set-targets-not-the-coach.md)).

### Coach

- **Model:** `claude-opus-5-6` for chat and drafts, held as one configuration value. The provider is set explicitly, because the package defaults to another one.
- **Settings:** effort medium, at most 10,000 output tokens and a 120-second timeout for chat; effort low, at most 4,000 tokens and 60 seconds for drafts. The limits include the model's thinking, which can't be turned off. No sampling parameters, tools, web access or automatic retries. The package's native structured output is used for drafts.
- **Sent for chat:** age, height, goal, targets, latest check-in, the last 28 days of logs, the last 20 messages and the question. Logs go in the system instructions, and earlier messages go as plain text only.
- **Sent for drafts:** the typed text, today's date and the names of available exercises. Nothing else.
- **Never sent:** name, email, health screening answer, formula version or date of birth.
- **Coach limits:** no diagnosis of injury or illness; no advice on drugs or dosing; no support for eating below the floor, purging or dehydration. It points to a professional, responds supportively to signs of disordered eating, says it can't change targets, and points to the check-in instead.
- **Input limit:** 2,000 characters per question or draft. Answers are shown as text, never as HTML.
- **Tracking-only people** can use drafts after consent. An existing conversation is hidden, not deleted.
- **Results:** a draft needs a normal finish and must pass the same validation as manual entries. Every other finish reason is a failure (R43). A chat answer that is cut off, refused or interrupted is also a failure: the partial text is removed, nothing is saved, and the question stays in the box (R39). Confirmed drafts save through the same path as manual entries.
- **Budget:** before each call, one locked step checks both limits and reserves the worst-case cost: maximum output plus input estimated at one token per two characters. Afterwards the actual cost replaces it. If usage is unknown, the reservation stays. The month is a UTC calendar month and the day follows the person's timezone. Prices are configuration values: $4 per million input tokens and $20 per million output.

### Starter exercises

From the prototype.

- **Bodyweight:** Pull-up, Chin-up, Dip.
- **Chest and shoulders:** Bench Press, Incline Bench Press, Incline Dumbbell Press, Dumbbell Bench Press, Chest Press Machine, Cable Fly, Pec Deck, Overhead Press, Dumbbell Shoulder Press, Lateral Raise, Rear Delt Fly, Face Pull.
- **Back:** Lat Pulldown, Single-arm Lat Pulldown, Barbell Row, T-Bar Row, Seated Cable Row, Dumbbell Row, Deadlift, Shrug.
- **Legs:** Romanian Deadlift, Squat, Hack Squat, Leg Press, Bulgarian Split Squat, Leg Extension, Leg Curl, Hip Thrust, Calf Raise.
- **Arms:** Barbell Curl, Dumbbell Curl, Hammer Curl, Preacher Curl, Triceps Pushdown, Overhead Triceps Extension, Skull Crusher.

### Other

- Configuration comes from two new environment variables, `ANTHROPIC_API_KEY` and `REGISTRATION_ALLOWED_EMAILS` (comma-separated). Both may be absent.
- The dashboard route keeps its name and address and becomes Today.
- The demo seeder refuses to run outside a local or testing environment. Demo people have verified emails.
- Sign-up keeps the starter kit's email verification. Locally, the verification link is written to the application log.

## Testing Decisions

A good test here checks what a person can observe, or a rule's result, and still passes when only the internals change.

There are two seams:

1. **HTTP feature tests** through the routes, with a fixed clock. They cover access, validation, privacy, saving, page data and the coach. AI is faked at the package's agent fake. Where that fake can't produce a case, such as an incomplete or refused answer, Anthropic's HTTP response is faked instead.
2. **Unit tests of the rules module** with tables of inputs: every goal, each side of every threshold, the floor, extreme body sizes, and missing data.

- **Prior art:** the starter kit's authentication and settings feature tests. New tests use Pest.
- **Existing tests stay unchanged,** including the shared `tests/Pest.php` and `tests/TestCase.php`, which a hook protects. Shared set-up for new tests goes in new files.
- **No test can make a paid call.** `phpunit.xml` sets the API key to empty, and the allowed list to the email existing tests register with. Each needs both an `env` entry with `force="true"` and a `server` entry; with `env` alone, a value exported in the shell still wins. Every coach test also blocks HTTP requests that aren't faked.
- **Screens** have no automated browser tests in the MVP. TypeScript, lint and a check of the running app with the demo people cover them.
- **PostgreSQL:** CI uses SQLite, so each ticket that changes the database also runs its migrations and screens on the local PostgreSQL database.
- **Paid AI calls** are never made by the build, so the running app is checked without a key. After the last ticket, the owner adds a key and tries one question, one food draft and one workout draft.

## How each constraint in the intent is met

| Constraint                                           | Met by                                             |
| :--------------------------------------------------- | :------------------------------------------------- |
| Rules set targets, not the coach (ADR 0001)          | R30, R31, R35, R40; rules module without AI access |
| Calorie floor and BMI limit                          | R12, R13, R31, R33, cut limit                      |
| Coach health limits                                  | R40                                                |
| Own data only; account deletion deletes everything   | R15–R18, R20, R39, R46                             |
| Coach consent, and what is never sent or stored      | R4, R37, R38                                       |
| AI spending limits; app works without AI             | R44, R45                                           |
| Existing tests unchanged; no paid calls in the build | Testing Decisions                                  |
| Public repository holds no personal health data      | R47 uses invented people only                      |

## Out of Scope

- Hosting and deployment, the first follow-up.
- Progress photos, voice input, sleep, steps, energy and hunger.
- Pounds and inches as a display option, a food database, barcode scanning, and MyFitnessPal or Apple Health sync.
- Training programmes, diet breaks, reminders, data export, social features and offline use.
- Two small prototype features: daily notes and the logging streak.

## Architecture impact

This is the first feature, so it needs `docs/architecture.md`.

- **Outside service:** Anthropic's API, new.
- **Data entities:** all of those under Data model.
- **Key flows:** run and decide a check-in; ask the coach with a budget reservation; turn text into a draft and confirm it.
- **Containers:** no change. The web app and PostgreSQL stay as they are, and nothing new uses the queue.

## Open questions from the intent

- **Judgement-call numbers** (±2% range, strength rates, starting percentages): carried forward as concern 2.
- **Calorie floors read only in summary:** carried forward as concern 1.

## Areas of concern

The owner decides each one. Merging the planning PR accepts the proposed resolutions.

1. **The calorie floor source is second-hand.** The guideline's full text wasn't readable during planning. Proposed: keep the floors as cautious product limits, and check the source before anyone else is invited. The cut limit now decides instead of the floor for most people on a cut. Its 30% is a judgement call: a guideline lists it as one way to set a deficit, but no study shows it is a safe maximum.
2. **Several numbers are judgement calls.** Proposed: keep them together in one place in the code, and review them after 8 weeks of real use.
3. **Own-data maintenance is noisy.** A 0.25 kg error in one weekly average moves it by about 275 kcal. Proposed: the 20% limit, which is new in this spec.
4. **Rates lag after a change.** The two-week rate includes days before the last change, so a check-in may react to the same problem twice. Seven days after a change, about 79% of the rate comes from before it, and after 14 days about 29%. Decided: leave 14 days between check-ins, and keep the 100–250 kcal limit on each step. The cost is that a suggested raise waits longer too, so the fast-loss warning points to raising the target by hand.
5. **`laravel/ai` hasn't been tried with `claude-opus-5-6`.** Its v1.7.0 source uses a request format this model should accept, but no real call was made. Proposed: the owner's check after the build.
6. **The build can't edit `.env.example`,** because project settings deny it. Proposed: the PRs name the new variables, and the owner adds them.
7. **Skill guidance conflicts with this spec.** The claude-api skill prefers Anthropic's own SDK and a fallback model after refusals. Proposed: this spec wins. Use `laravel/ai`, and show refusals as a message.
8. **Age and health answers are self-reported.** Proposed: accept this while registration is limited to people the owner knows.
9. **Small choices nobody discussed:** optional RPE stays from the prototype, a 1 cm waist change counts as progress, a target within 25 kcal of the floor counts as at it, and a single rep counts as its own weight instead of using Epley. Proposed: accept.
10. **Check-in timing changed slightly.** The interview said every 7 days, with each result kept. The wait is now 14 days (concern 4). Results that can't be judged aren't saved and don't use up the wait, and the first can be judged after 14 days. Otherwise one missed log would cost a week. Proposed: accept.
11. **The coach also gets the latest check-in,** which the interview didn't list. Without it, the coach can't explain a suggestion. Proposed: accept, and name it on the consent screen.
12. **The warning before a cut near underweight is a draft.** The cut-off of 20 and the warning signs are judgement calls. Proposed: a health professional checks the wording before anyone else is invited.

## Further Notes

- `claude-opus-5-6` requires Anthropic to keep requests for 30 days, and flagged content can be kept longer. The consent screen says so.
- At the planned use of 60 questions and 150 drafts a month, estimated cost is about $5.
- Evidence: [Mifflin-St Jeor review](https://pure.psu.edu/en/publications/comparison-of-predictive-equations-for-resting-metabolic-rate-in-/), [FAO activity levels](https://www.fao.org/4/Y5686e/y5686e07.htm), [cut rate](https://pubmed.ncbi.nlm.nih.gov/24864135/), [bulk rate](https://pmc.ncbi.nlm.nih.gov/articles/PMC6680710), [protein](https://pubmed.ncbi.nlm.nih.gov/28698222/), [calorie ranges](https://pmc.ncbi.nlm.nih.gov/articles/PMC5819889).
