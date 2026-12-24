# Body insights: the owner's brief

Asked for on 2026-12-23. It covers five tickets, built in this order. Details here win over the old prototype.

## Decisions for all five

- The five main screens stay. The new parts live on **Body**, split into **Overview**, **Photos** and **Measurements**. Measurements keeps everything Body does today.
- Everything here informs. Only the rules in `app/Guidance` set targets (ADR 0001). Nothing here changes a target, a check-in or a safety limit.
- **Tracking-only people** see only Photos (without the AI review) and Measurements. They see no BMI, weight ranges, muscular potential, macros or AI review, and the server refuses them too. This group includes people who have had an eating disorder.
- Wording is neutral. No streaks, no praise for losing weight, no red or green to mean good or bad.
- Formulas can be used, but write all text ourselves. Don't copy wording or design from tdeecalculator.net.

## 1. Clearer activity levels

On set-up and on Settings, each level says how many workouts a week it means. The values and factors stay the same. Only the words change, based on proposal 5 in `docs/research/calculation-evidence.md`:

| Level         | Text                                                                         |
| :------------ | :--------------------------------------------------------------------------- |
| `sitting`     | Mostly sitting: desk job, 0 to 2 workouts a week                             |
| `light`       | Light: desk job with 3 to 5 workouts a week, or on your feet part of the day |
| `active`      | Active: on your feet most of the day, or part of it with 6 to 7 workouts     |
| `very_active` | Very active: physical job, or long hard training most days                   |

Say that a workout means about an hour, and that check-ins correct a wrong choice. Changing the level never changes a current target.

## 2. Your numbers (Body, Overview)

Worked out on the server from the profile and the 7-day average weight, falling back to the latest weigh-in. Each has one or two plain sentences on what it means and its limits.

- **BMI** with its category. Say that it can't tell muscle from fat. Below 18.5, and from 18.5 up to 20, use the app's existing warnings, not new ones.
- **Ideal weight:** the range of the Hamwi, Devine, Robinson and Miller formulas, with each shown. Say they use height only, come from medicine dosing and insurance tables, and aren't goals.
- **Maximum muscular potential:** Martin Berkhan's rule for drug-free lifters: height in cm minus 100 is the weight in kg at about 5% body fat. Show 5%, 10% and 15% by keeping lean mass the same. It was made for men, so with the female formula say there is no good estimate instead. Call it a rough rule of thumb, not a goal.
- **Macros** for maintenance, cutting and bulking, each in three splits (protein/fat/carbs): moderate carb 30/35/35, lower carb 40/40/20, higher carb 30/20/50. Calories come from the app's own rules, with its floor and cut limit, not a flat 500 kcal. Say clearly that these are examples and that the person's real target is on Goal. A BMI below 18.5 shows no cutting tab.

Check every formula against its source and cite it in the spec. If a source disagrees with this brief, stop and say so. Expected values, before rounding for display:

| Person                | Hamwi | Devine | Robinson | Miller |  BMI | Potential at 5/10/15% |
| :-------------------- | ----: | -----: | -------: | -----: | ---: | :-------------------- |
| Male, 180 cm, 80 kg   |  77.3 |   75.0 |     72.6 |   71.5 | 24.7 | 80.0 / 84.4 / 89.4    |
| Female, 165 cm, 62 kg |  56.4 |   56.9 |     57.4 |   59.8 | 22.8 | none                  |

## 3. Progress photos (Body, Photos)

Like the prototype's Body tab: add a photo with a date and pose, a gallery by date, and a comparison of two dates in the same pose, with a slider and side by side.

- **Poses:** front, side and back relaxed; front and back double biceps; front lat spread; side chest; side triceps; legs front; legs back.
- **Private:** stored on a private disk and served only through a route that checks the owner. No public or guessable address, and never cached by a shared cache.
- **Safe files:** JPEG, PNG and WebP, checked by content. Shrink in the browser, then re-encode on the server to at most 1600 pixels, which also removes location and camera data. Limit the size and the number per person.
- **Deletion:** deleting a photo or an account deletes the files too, not only the records. A failed upload leaves neither.
- **Hosting:** Laravel Cloud loses files on disk at each deploy, so production needs a private bucket. Use Laravel's default disk, so that only settings change, and add the bucket steps to `docs/architecture.md`.
- Tips for comparable photos, and advice to leave the face out.

## 4. AI photo review

A button on Photos that reviews one date, or compares two. It returns a body fat range, stronger and less developed muscle groups, what changed, and what makes the photos hard to compare.

- **Its own consent,** separate from the coach's: photos go to Anthropic, for how long they are kept, and how to turn it off. The coach's consent doesn't cover photos. Nothing is sent without pressing the button.
- Send at most 6 photos, with pose and date only. No name, email or date of birth.
- The estimate is always a range, labelled rough, and never used in any calculation. No judgement of looks, no diagnosis, no calorie advice, and no goal suggestions.
- If the photos suggest someone may be underweight, or the review refuses, show a kind, neutral message.
- Use the existing Claude model and coach code: `CoachAccess`, one attempt, checked structured output. `AiBudget` counts only text today, so it must also reserve the cost of images, using Anthropic's documented image token rule.
- Save each review so it can be read again and deleted. Deleting a photo deletes the reviews that used it.
- Tests use fakes. There is no API key, so say that no real call was made.

## 5. 3D muscle map (Body, Overview)

A body that can be turned and tapped, showing which muscle groups were trained. It is a general figure, not the person's own shape.

- **Groups:** chest, shoulders, biceps, triceps, forearms, upper back, lats, lower back, abs, glutes, quads, hamstrings, calves.
- **Colour** shows the sets in the last 7 days: one matte green scale with a key, and grey for none. Tapping a group shows its sets, the last day trained and the exercises.
- Each starter exercise gets main and helping groups. A main group counts a full set and a helping one half; mark that as a judgement call. People choose the main group for their own exercises, and older ones without a group are listed as "not grouped".
- **The figure is built in code** from simple shapes with named parts. Don't download a model: good ones have unclear licences and large files.
- Load it only when shown. If 3D isn't available, or someone prefers less motion or uses a screen reader, a list with the same figures does the whole job. The list is always there.

## Not included

Body fat as an input to targets, a 3D body made from photos, sharing photos, and reminders.
