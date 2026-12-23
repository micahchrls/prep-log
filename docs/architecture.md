# Prep Log architecture

Artifact: <https://claude.ai/artifact/QyznbQF6jPUYLn29N9WAkL> (private to the owner; slug `c23773c6-2056-42dd-ad73-5f2b9873d0bd`, last published 2026-12-22 from commit `0919816`).
Updated: 2026-12-23. Every part of the [MVP spec](../intent/mvp/spec.md) is built, and so are the [body insights](../intent/body-insights/spec.md).

## Purpose

Prep Log is for adults working toward a fitness goal. They log weight, food, lifts and measurements, and a check-in based on fixed rules may suggest a target change. Terms are defined in the [glossary](../GLOSSARY.md).

Today the repo holds accounts, sign-in, settings, invite-only registration, navigation between the five main screens, set-up with adult and health screening, weigh-ins with their trend, food entries with daily totals, lifts with key lifts and strength trends, measurements with their changes, figures that explain a person's body (BMI, ideal weight, muscular potential and example macros), a map of the muscle groups trained in the last 7 days, private progress photos with a comparison of two dates and an AI review, and goals with targets that start from formulas or logs and can be set by hand, progress against them, check-ins that judge the goal and may suggest a new target, which a person accepts or rejects, drafts of food entries and sets that the coach makes from typed text, and one conversation with the coach about the logs.

## 1. System context

```mermaid
flowchart LR
  person([Person]) -- "logs, runs check-ins; asks questions" --> app[Prep Log]
  owner([Owner]) -- "sets allowed emails and the API key" --> app
  app -- "sends typed food and workouts; questions with recent logs; chosen progress photos" --> ai[Anthropic API]
  app -- "writes verification and reset emails" --> mail["Resend (locally, the application log)"]
```

- **Anthropic answers the coach's requests and reviews photos.** It never receives a person's name, email, date of birth or health screening answer. Photos go there only after a consent of their own, and each time the person presses the button.
- **Resend delivers verification and password reset emails** in production, so it receives the person's email address and those emails. Locally, emails are written to the application log.

## 2. Containers

```mermaid
flowchart LR
  ui[Browser UI] -- "Inertia page requests and form posts" --> web[Web app]
  ui -- "coach questions, answered as a stream" --> web
  web -- "reads and writes records, sessions, cache" --> db[(PostgreSQL)]
  web -- "writes, reads and deletes photos" --> files[(File storage)]
  worker[Queue worker] -- "polls for jobs" --> db
  web -- "draft and chat requests over HTTPS" --> ai[Anthropic API]
```

| Container    | Tech                                             | Responsibility                                                                                                                       | Decided in                                                           |
| :----------- | :----------------------------------------------- | :----------------------------------------------------------------------------------------------------------------------------------- | :------------------------------------------------------------------- |
| Browser UI   | React 19, Inertia 3, TypeScript, Tailwind 4      | Screens and forms; charts with Recharts                                                                                              | Starter kit; charts in the spec                                      |
| Web app      | PHP 8.5, Laravel 13, Fortify                     | Sign-in, settings, weigh-ins, food, lifts, measurements, goals, targets and check-ins; coach consent; drafts, chat and the AI budget | Starter kit; [ADR 0001](adr/0001-rules-set-targets-not-the-coach.md) |
| PostgreSQL   | PostgreSQL 17                                    | All records, plus sessions, cache and the job queue                                                                                  | Project set-up                                                       |
| File storage | A folder locally, a private bucket in production | Progress photos. Nothing opens them but the web app                                                                                  | [ADR 0003](adr/0003-store-progress-photos-as-private-files.md)       |
| Queue worker | Laravel queue, started by the dev command        | Runs background jobs. The app has none, and the MVP adds none.                                                                       | Starter kit                                                          |

The MVP added no containers, and progress photos add the file storage. The MVP adds one outside service, Anthropic, called through `laravel/ai`. Production adds Resend for email. Each request is sent once: the package's own retry is turned off.

## 3. Data model

The main entities are `USER`, `PASSKEY`, `PROFILE`, `WEIGH_IN`, `FOOD_ENTRY`, `EXERCISE`, `SET`, `KEY_LIFT`, `MEASUREMENT`, `PROGRESS_PHOTO`, `PHOTO_REVIEW`, `GOAL`, `TARGET`, `CHECK_IN`, `COACH_MESSAGE` and `AI_REQUEST`.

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
  USER ||--o{ PROGRESS_PHOTO : "adds"
  USER ||--o{ PHOTO_REVIEW : "keeps"
  PHOTO_REVIEW }o--|{ PROGRESS_PHOTO : "describes"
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
- **Coach consent is a time on the profile.** Empty means no data may be sent to Anthropic. One check, `CoachAccess`, covers the key and the consent for every coach feature. Photo reviews have a second consent, and neither turns on the other.
- **A question and its answer are saved together,** only after a normal finish. Someone tracking only can't ask, and their earlier conversation is hidden, not deleted.
- **Deleting an account deletes the person's records.** AI requests stay for cost tracking, with the link to the person removed. They hold no message text.
- **A photo is a record and a file.** Three actions keep them in step, and deleting an account deletes its folder of files. A person has one photo for each date and pose, and at most 500.
- **A photo review describes up to 6 photos** and is deleted with any of them. Nothing but its owner's screen reads it: no calculation and no coach request.
- **Starter exercises have no owner.** A person's own exercises are visible only to them.
- **Muscle groups are columns on `EXERCISE`:** a main group and a list of helping groups. A person's own exercise may have no main group, and then the muscle map leaves it out.

## 4. Key flows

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
  C->>D: Read recent logs and the last 20 messages
  C->>B: Request the worst-case cost
  B->>D: Check both limits and reserve, under one lock
  alt Over a limit
    B-->>P: Refuse and say when it resets
  else Reserved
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

### Review progress photos

```mermaid
sequenceDiagram
  actor P as Person
  participant C as Coach
  participant B as AI budget
  participant F as File storage
  participant A as Anthropic API
  participant D as PostgreSQL
  P->>C: Choose up to 6 photos and press the button
  C->>C: Check tracking-only, API key and the photo consent
  C->>D: Find the photos through their owner
  C->>F: Read the files
  C->>B: Reserve the cost of the images, the text and the longest answer
  C->>A: Send the photos, poses and dates, once
  A-->>C: Structured answer
  alt Not suitable, or refused
    C-->>P: Show one kind message, save nothing
  else Incomplete or invalid
    C-->>P: Say so, save nothing
  else Valid
    C->>D: Check under a lock that the photos are still there, then save
    C-->>P: Show the review
  end
```

## 5. Components

Inside the web app. This view exists to show one boundary: the coach can't reach targets or log entries, except through a draft the person confirms.

```mermaid
flowchart LR
  ui[Browser UI] -- "credentials, settings" --> auth[Accounts and settings]
  ui -- "entries, confirmed drafts" --> log[Logging]
  ui -- "start a goal, set targets, run a check-in, accept, reject" --> check["Goals, targets and check-ins"]
  ui -- "questions, typed text" --> coach["Coach: drafts, chat and photo reviews"]
  check -- "figures" --> rules[Rules module]
  coach -- "worst-case cost" --> budget["AI budget"]
  coach -- "consent" --> db
  auth -- "users, passkeys, sessions" --> db[(PostgreSQL)]
  log -- "log entries" --> db
  check -- "goals, targets, check-ins" --> db
  budget -- "reservations, costs" --> db
  coach -- "reads logs, saves messages" --> db
  coach -- "requests" --> ai["Anthropic API"]
```

The rules module takes figures and returns a result. It has no database or AI access, so its tests need neither.

The body figures on Overview come from the same module, but nothing that sets a target reads them. They are never sent to someone tracking only.

## 6. Deployment

Not live yet: issue #58 tracks the first deploy. Production will run on Laravel Cloud ([ADR 0002](adr/0002-host-on-laravel-cloud.md)).

| Part         | Locally                                                 | In production                                                 |
| :----------- | :------------------------------------------------------ | :------------------------------------------------------------ |
| Web app      | The developer's machine, started by `composer run dev`  | Laravel Cloud app cluster, PHP 8.5                            |
| Queue worker | Started by the same command                             | None. The app has no jobs                                     |
| PostgreSQL   | Docker container `pg`, port 5433                        | Laravel Serverless Postgres in the same region, "Prod" preset |
| File storage | `storage/app/private`                                   | A private Laravel Cloud bucket. Not set up yet                |
| Email        | The application log                                     | Resend's test sender, which only reaches the owner            |
| CI           | GitHub Actions, on every pull request; in-memory SQLite | The same checks on `main`, then the `deploy` job              |

### Production settings

Set these in Laravel Cloud, never in the repository. It fills in the database settings and `APP_URL` itself.

| Setting                       | Value                                                                                                         |
| :---------------------------- | :------------------------------------------------------------------------------------------------------------ |
| `APP_NAME`                    | `Prep Log`                                                                                                    |
| `VITE_APP_NAME`               | `Prep Log`. The build puts it in page titles, so rebuild after changing it                                    |
| `APP_ENV`, `APP_DEBUG`        | `production`, `false`                                                                                         |
| `APP_URL`                     | Leave it to Laravel Cloud, which uses the free address. Check it after the first deploy                       |
| `APP_KEY`                     | A new key for production. Changing it breaks passkeys, two-factor codes and sign-ins                          |
| `REGISTRATION_ALLOWED_EMAILS` | The email of the owner's Resend account. Several are separated by commas, and empty means nobody can register |
| `MAIL_MAILER`                 | `resend`                                                                                                      |
| `MAIL_FROM_ADDRESS`           | `onboarding@resend.dev`, Resend's test sender                                                                 |
| `MAIL_FROM_NAME`              | `Prep Log`                                                                                                    |
| `RESEND_API_KEY`              | A key from the owner's Resend account                                                                         |
| `SESSION_DRIVER`              | `database`                                                                                                    |
| `SESSION_SECURE_COOKIE`       | `true`                                                                                                        |
| `CACHE_STORE`                 | `database`. The AI budget's lock uses it                                                                      |
| `INERTIA_SSR_ENABLED`         | `false`                                                                                                       |
| `ANTHROPIC_API_KEY`           | A key made for production, with a spend limit. Without it, only the coach is off                              |

Leave `DB_POOLING` unset. One person doesn't need pooled connections, and they haven't been tested.

### Photo storage

Laravel Cloud loses files on disk at each deploy, so photos need a [bucket](https://laravel.com/cloud/docs/resources/object-storage). Add it before anyone adds a photo in production:

1. In the environment, choose **Add bucket**, then **Laravel Object Storage**.
2. Give it **private** visibility. Photos must never have a public address.
3. Choose where the files are kept with care, because it can't be changed later.
4. Make it the **default disk**. Laravel Cloud then sets `FILESYSTEM_DISK` and the bucket's keys itself, so add none of them by hand.
5. Deploy again. Settings only reach the app with a new deploy.
6. Add a photo, deploy once more, and check that it still opens. Then delete it.

- **PHP needs** the `gd` and `exif` extensions. Laravel Cloud [lists both](https://cloud.laravel.com/docs/environments), and `php -m` in the environment's **Commands** shows them.
- **Uploads:** the app accepts 2 MB, and the browser shrinks photos to less. Laravel Cloud doesn't document its own limit, so step 6 tests it.
- **Backups:** the database's backups hold no photos, and Laravel Cloud documents none for buckets. People keep their own originals.

### No domain for now

The app starts on the free `laravel.cloud` address, for the owner only.

- **First deploy:** the address exists only after it succeeds. Check that `APP_URL` matches it, then deploy once more before signing up, so that links and passkeys use it.
- **Don't rename the app or environment in Laravel Cloud.** The address is made from their names, so it would change, and passkeys would stop working.
- **Email reaches only the owner.** Resend's test sender refuses every address except the one on its own account, so nobody else can verify an email or reset a password.
- **Laravel Cloud's firewall and rate limiting rules don't apply** to the free address. The app still limits sign-in attempts itself.

**To invite anyone, add a domain first.** Connect it, attach Resend in Laravel Cloud with that domain, remove the four email settings above so they don't override it, and redeploy. Then add passkeys again. Logs aren't affected.

### Build and deploy

- **Build commands:** `composer install --no-dev`, `npm ci`, `npm run build`, then `php artisan optimize`.
- **Deploy command:** `php artisan migrate --force`.
- **Turn off push to deploy** in Laravel Cloud, turn on the deploy hook, and save its address as the GitHub Actions secret `LARAVEL_CLOUD_DEPLOY_HOOK`. The `deploy` job then deploys a commit on `main` once it passes CI. When merges land close together, only the newest is checked and deployed. Without the secret it does nothing.
- **Never run `db:seed`.** The demo people refuse to be created outside a local or test environment.

### When something goes wrong

- **Bad release:** use **Roll back** on the previous deployment. Laravel Cloud keeps only one, so for anything older, redeploy its commit. Neither undoes a migration, so a release that changes the database must also work with the previous code.
- **Lost or damaged data:** in the database's **Backups** section, choose **Restore point-in-time**. It makes a new database and leaves the old one alone, so then attach the new one and redeploy. The "Prod" preset keeps 7 days.
- **The spending limit stops the app:** raise the limit in Laravel Cloud's billing settings and it starts again.

## 7. Decisions and open risks

**Decisions**

- [ADR 0001](adr/0001-rules-set-targets-not-the-coach.md): fixed rules set every target; the coach explains and drafts.
- [ADR 0002](adr/0002-host-on-laravel-cloud.md): production runs on Laravel Cloud, without server rendering.
- [ADR 0003](adr/0003-store-progress-photos-as-private-files.md): progress photos are private files that only the app opens.
- [ADR 0004](adr/0004-send-photos-to-anthropic-only-on-request.md): photos go to Anthropic only on request, after a consent of their own.
- [MVP spec](../intent/mvp/spec.md): the app keeps its own coach messages, because the AI package's conversation tables don't delete with the person.
- [MVP spec](../intent/mvp/spec.md): AI spending stops at $10 a month in total and 30 requests per person per day, reserved before each call.

**Open risks**, from the spec's areas of concern

- The calorie floors come from summaries of a guideline, not its full text. Check it before anyone else is invited.
- Several check-in numbers are judgement calls. Review them after 8 weeks of real use.
- `laravel/ai` hasn't been tried with `claude-opus-5-6`. The owner makes the first real call after the build.
- Photo reviews were only tested with fake answers. Whether Claude keeps to the instructions with real photos is unproven, so the owner tries them first.
- Coach answers and photo reviews can take 120 seconds. Laravel Cloud's request time limit isn't in its docs, so a long answer is tested on the live site.
- CI doesn't test PostgreSQL. Each ticket that changes the database is also checked on the local one.
- Age and health answers are self-reported. That is acceptable only while the owner knows everyone who can register.
