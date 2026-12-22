# Prep Log architecture

Artifact: <https://claude.ai/artifact/QyznbQF6jPUYLn29N9WAkL> (private to the owner; slug `c23773c6-2056-42dd-ad73-5f2b9873d0bd`, last published 2026-12-22 from commit `0919816`).
Updated: 2026-12-22. Parts marked (planned) come from the [MVP spec](../intent/mvp/spec.md) and aren't built yet.

## Purpose

Prep Log is for adults working toward a fitness goal. They log weight, food, lifts and measurements, and a check-in based on fixed rules may suggest a target change. Terms are defined in the [glossary](../GLOSSARY.md).

Today the repo holds accounts, sign-in, settings, invite-only registration, navigation between the five main screens, set-up with adult and health screening, weigh-ins with their trend, food entries with daily totals, lifts with key lifts and strength trends, measurements with their changes, and goals with targets that start from formulas or logs and can be set by hand, progress against them, and check-ins that judge the goal and may suggest a new target, which a person accepts or rejects, and drafts of food entries that the coach makes from typed text. The rest is planned.

## 1. System context

```mermaid
flowchart LR
  person([Person]) -- "logs, runs check-ins; asks questions (planned)" --> app[Prep Log]
  owner([Owner]) -- "sets allowed emails and the API key" --> app
  app -- "sends typed food; questions with recent logs (planned)" --> ai[Anthropic API]
  app -- "writes verification and reset emails" --> mail[(Local application log)]
```

- **Anthropic is the only outside service.** It never receives a person's name, email, date of birth or health screening answer.
- **There is no mail provider.** Locally, emails are written to the application log.

## 2. Containers

```mermaid
flowchart LR
  ui[Browser UI] -- "Inertia page requests and form posts" --> web[Web app]
  ui -- "coach questions, answered as a stream (planned)" --> web
  web -- "reads and writes records, sessions, cache" --> db[(PostgreSQL)]
  worker[Queue worker] -- "polls for jobs" --> db
  web -- "draft requests over HTTPS; chat (planned)" --> ai[Anthropic API]
```

| Container    | Tech                                        | Responsibility                                                                                                                                      | Decided in                                                           |
| :----------- | :------------------------------------------ | :-------------------------------------------------------------------------------------------------------------------------------------------------- | :------------------------------------------------------------------- |
| Browser UI   | React 19, Inertia 3, TypeScript, Tailwind 4 | Screens and forms; charts with Recharts                                                                                                             | Starter kit; charts in the spec                                      |
| Web app      | PHP 8.5, Laravel 13, Fortify                | Sign-in, settings, weigh-ins, food, lifts, measurements, goals, targets and check-ins; coach consent; food drafts and the AI budget; chat (planned) | Starter kit; [ADR 0001](adr/0001-rules-set-targets-not-the-coach.md) |
| PostgreSQL   | PostgreSQL 17                               | All records, plus sessions, cache and the job queue                                                                                                 | Project set-up                                                       |
| Queue worker | Laravel queue, started by the dev command   | Runs background jobs. The app has none, and the MVP adds none.                                                                                      | Starter kit                                                          |

The MVP adds no containers. It adds one outside service, Anthropic, called through `laravel/ai`. Each request is sent once: the package's own retry is turned off.

## 3. Data model

`USER`, `PASSKEY`, `PROFILE`, `WEIGH_IN`, `FOOD_ENTRY`, `EXERCISE`, `SET`, `KEY_LIFT`, `MEASUREMENT`, `GOAL`, `TARGET`, `CHECK_IN` and `AI_REQUEST` exist today. `COACH_MESSAGE` is planned.

```mermaid
erDiagram
  USER ||--o{ PASSKEY : "signs in with"
  USER ||--o| PROFILE : "has"
  USER ||--o{ GOAL : "works toward"
  GOAL ||--o{ TARGET : "has over time"
  GOAL ||--o{ CHECK_IN : "is judged by"
  USER ||--o{ WEIGH_IN : "logs"
  USER ||--o{ FOOD_ENTRY : "logs"
  USER ||--o{ MEASUREMENT : "logs"
  USER ||--o{ SET : "logs"
  EXERCISE ||--o{ SET : "is performed in"
  USER |o--o{ EXERCISE : "adds own"
  USER ||--o{ KEY_LIFT : "chooses up to six"
  EXERCISE ||--o{ KEY_LIFT : "is chosen as"
  USER ||--o{ COACH_MESSAGE : "keeps"
  USER |o--o{ AI_REQUEST : "spends budget on"
```

- **One active goal:** at most one goal per person has no end date.
- **Targets are dated.** The latest one effective on a day applies to that day, so past days keep the target they had.
- **Averages, weekly rates, e1RM and totals are calculated, not stored.** Two exceptions keep the figures they used: a goal with its starting target, and a saved check-in.
- **Coach consent is a time on the profile.** Empty means no data may be sent to Anthropic. One check, `CoachAccess`, covers the key and the consent for every coach feature.
- **Deleting an account deletes the person's records.** AI requests stay for cost tracking, with the link to the person removed. They hold no message text.
- **Starter exercises have no owner.** A person's own exercises are visible only to them.

## 4. Key flows

The first exists. Of the last, food drafts exist and workout drafts are planned. The coach's answers are planned.

### Run and decide a check-in

```mermaid
sequenceDiagram
  actor P as Person
  participant W as Check-ins and targets
  participant R as Rules module
  participant D as PostgreSQL
  P->>W: Run check-in
  W->>D: Read goal, dated targets and recent logs
  W->>R: Pass the figures
  R-->>W: Result, reasons and any suggested target
  alt The logs can't be judged yet
    W-->>P: Say what is missing, save nothing
  else Judged
    W->>D: Save the figures, result and reasons
    W-->>P: Show the result and any suggestion
    P->>W: Accept or reject
    W->>D: Save the decision, and the new target if accepted
  end
```

### Ask the coach

```mermaid
sequenceDiagram
  actor P as Person
  participant C as Coach
  participant B as AI budget
  participant D as PostgreSQL
  participant A as Anthropic API
  P->>C: Send a question
  C->>C: Check API key, consent and tracking-only
  C->>B: Request the worst-case cost
  B->>D: Check both limits and reserve, under one lock
  alt Over a limit
    B-->>P: Refuse and say when it resets
  else Reserved
    C->>D: Read recent logs and the last 20 messages
    C->>A: Send question, logs and messages
    A-->>P: Stream the answer through the web app
    alt Normal finish
      C->>D: Save question and answer
    else Cut off, refused or interrupted
      C-->>P: Replace the answer with a message, save neither
    end
    B->>D: Replace the reservation with the actual cost, if known
  end
```

### Turn typed text into log entries

```mermaid
sequenceDiagram
  actor P as Person
  participant C as Coach
  participant B as AI budget
  participant A as Anthropic API
  participant L as Logging
  participant D as PostgreSQL
  P->>C: Type a meal or workout
  C->>B: Check limits and reserve the cost
  C->>A: Send the text and today's date, plus exercise names for a workout
  A-->>C: Structured lines
  C->>C: Reject incomplete, refused or invalid output
  C-->>P: Show an editable draft
  P->>L: Edit, pick the date and confirm
  L->>L: Validate like any manual entry
  L->>D: Save the entries
```

## 5. Components

Inside the web app. This view exists to show one boundary: the coach can't reach targets or log entries, except through a draft the person confirms.

```mermaid
flowchart LR
  ui[Browser UI] -- "credentials, settings" --> auth[Accounts and settings]
  ui -- "entries, confirmed drafts" --> log[Logging]
  ui -- "start a goal, set targets, run a check-in, accept, reject" --> check["Goals, targets and check-ins"]
  ui -- "questions, typed text" --> coach["Coach: food drafts; chat (planned)"]
  check -- "figures" --> rules[Rules module]
  coach -- "worst-case cost" --> budget["AI budget"]
  coach -- "consent" --> db
  auth -- "users, passkeys, sessions" --> db[(PostgreSQL)]
  log -- "log entries" --> db
  check -- "goals, targets, check-ins" --> db
  budget -- "reservations, costs" --> db
  coach -- "reads logs, saves messages (planned)" --> db
  coach -- "requests" --> ai["Anthropic API"]
```

The rules module takes figures and returns a result. It has no database or AI access, so its tests need neither.

## 6. Deployment

Local only. Hosting is the first follow-up after the MVP.

| Part                      | Where it runs                                                         |
| :------------------------ | :-------------------------------------------------------------------- |
| Web app, queue and assets | On the developer's machine, started together by `composer run dev`    |
| PostgreSQL                | Docker container `pg`, port 5433                                      |
| CI                        | GitHub Actions, on every pull request and on `main`; in-memory SQLite |

Two new environment variables configure the MVP: `ANTHROPIC_API_KEY` and `REGISTRATION_ALLOWED_EMAILS`. Without a key, only the coach is unavailable, and its screen says so. Without allowed emails, nobody can register.

## 7. Decisions and open risks

**Decisions**

- [ADR 0001](adr/0001-rules-set-targets-not-the-coach.md): fixed rules set every target; the coach explains and drafts.
- [MVP spec](../intent/mvp/spec.md): the app keeps its own coach messages, because the AI package's conversation tables don't delete with the person.
- [MVP spec](../intent/mvp/spec.md): AI spending stops at $10 a month in total and 30 requests per person per day, reserved before each call.

**Open risks**, from the spec's areas of concern

- The calorie floors come from summaries of a guideline, not its full text. Check it before anyone else is invited.
- Several check-in numbers are judgement calls. Review them after 8 weeks of real use.
- `laravel/ai` hasn't been tried with `claude-opus-5-6`. The owner makes the first real call after the build.
- CI doesn't test PostgreSQL. Each ticket that changes the database is also checked on the local one.
- Age and health answers are self-reported. That is acceptable only while the owner knows everyone who can register.
