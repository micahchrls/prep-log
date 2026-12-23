# Spec: Body insights

From: `intent/body-insights/brief.md`. Status: approved with the brief on 2026-12-23. Requirements here start with B, so they never clash with R1 to R48 of the [MVP spec](../mvp/spec.md), whose rules still apply. R12, R21, R27 and R46 in particular apply to every ticket.

| Ticket                                                                  | Requirements |
| :---------------------------------------------------------------------- | :----------- |
| [#63](https://github.com/micahchrls/prep-log/issues/63) Activity levels | B1 to B3     |
| [#64](https://github.com/micahchrls/prep-log/issues/64) Your numbers    | B4 to B13    |
| [#65](https://github.com/micahchrls/prep-log/issues/65) Progress photos | B14 to B23   |
| [#66](https://github.com/micahchrls/prep-log/issues/66) AI photo review | B24 to B34   |
| [#67](https://github.com/micahchrls/prep-log/issues/67) Muscle map      | B35 to B44   |

## Problem Statement

A person sees whether they follow their plan, but not what their figures mean for their body. The activity choices don't say where training fits, there is no place for progress photos, and nothing shows which muscles their training covers.

## Solution

Body gets three parts. **Overview** explains figures worked out from the profile and weigh-ins, and shows trained muscle groups on a drawing. **Photos** keeps private progress photos and can ask Claude to review them. **Measurements** is what Body was before. Everything informs. Only the rules in `app/Guidance` set targets ([ADR 0001](../../docs/adr/0001-rules-set-targets-not-the-coach.md)).

## Requirements

"Person" means a signed-in user who finished set-up. "Only my own" means another person's record returns not found.

### Activity levels

B1. As a person, I want each activity level to say how many workouts a week it means, so that I choose the right one. Done when: set-up and Settings show the four texts below, for the same values and factors.

B2. As a person, I want to know what counts as a workout and what a wrong choice does, so that I can choose without worry. Done when: both screens say that a workout is about an hour and that check-ins correct a wrong choice, and each text can be read in full on a 375-pixel-wide screen.

B3. As a person, I want to change my level without surprises. Done when: changing it leaves the current target as it is.

### Your numbers

B4. As a person, I want Body split into Overview, Photos and Measurements, so that each part is easy to find. Done when: each part has its own address, Measurements does everything Body did, and Body opens on Overview.

B5. As a person who only tracks, I want no figures that judge my body. Done when: I see only Photos and Measurements, Body opens on Measurements, the address of Overview is refused by the server, and none of its figures are in any response.

B6. As a person, I want my BMI and its category, so that I know where I stand. Done when: it uses the 7-day average, or else the latest weigh-in, and the text says that it can't tell muscle from fat.

B7. As a person with a low weight, I want the same warnings as elsewhere in the app. Done when: below 18.5 the Overview shows why the Goal screen refuses a cut, or the advice to stop the cut I'm on, and from 18.5 up to 20 it shows the Goal screen's warning. It adds none of its own.

B8. As a person, I want the ideal weight by four formulas, so that I see how rough they are. Done when: the range and each of Hamwi, Devine, Robinson and Miller show for my height and formula version, and the text says that they use height only, where they come from, and that they aren't goals.

B9. As a person whose height the formulas weren't made for, I want no made-up figure. Done when: below 5 feet (152.4 cm), and where a formula's result would be underweight, the Overview says there is no good estimate.

B10. As a person using the male formula, I want a rough idea of my muscular potential. Done when: the weights at 5%, 10% and 15% body fat show with equal lean mass, called a rough rule of thumb and not a goal, with a note outside 170 to 190 cm.

B11. As a person using the female formula, or shorter than 160 cm, I want honesty instead of a wrong number. Done when: the Overview says there is no good estimate, and why.

B12. As a person, I want example macros for maintenance, cutting and bulking, so that I see what different splits look like. Done when: each shows three splits, the calories are those the Goal screen would give, no split adds up to less than them, and the text says these are examples and that my real target is on Goal.

B13. As a person with a BMI below 18.5, I want no figures for a cut. Done when: cutting isn't in the response at all.

### Progress photos

B14. As a person, I want to add a photo with a date and a pose. Done when: it is saved for today or an earlier date in my timezone, and the ten poses below are offered.

B15. As a person, I want my photos by date. Done when: the newest date comes first, and each photo names its pose.

B16. As a person, I want to compare two dates in the same pose. Done when: I choose a pose and two dates, see them with a slider or side by side, and can do both with a keyboard.

B17. As a person, I want nobody else to see my photos. Done when: a photo opens only for its signed-in owner, everyone else gets not found, its address can't be guessed, no cache may store it, and the file's own path can't be opened.

B18. As a person, I want location and camera data gone. Done when: the stored file is a new JPEG without the original's metadata, the right way up, at most 1,600 pixels on its long side.

B19. As the owner, I want only safe files. Done when: anything but a JPEG, PNG or WebP by content is refused, as are files over 2 MB or 16 million pixels.

B20. As the owner, I want storage to stay bounded. Done when: a person can keep at most 500 photos, and one for each date and pose.

B21. As a person, I want deleting to delete. Done when: deleting a photo, or my account, deletes the files as well as the records, and a file that can't be deleted keeps its record and says so.

B22. As a person, I want a failed upload to leave nothing behind. Done when: no file stays without a record, and no record without a file.

B23. As a person, I want photos that compare well. Done when: the screen gives tips and advises leaving the face out.

### AI photo review

B24. As a person, I want to agree to photo reviews separately. Done when: the coach's consent doesn't turn them on and theirs doesn't turn on the coach; the consent says what is sent, to whom, for how long it is kept and how to turn it off; and I can withdraw it.

B25. As a person, I want nothing sent unless I ask. Done when: a request is made only by pressing the review button, after consent and with an API key.

B26. As a person, I want to know which photos are sent. Done when: they are named right above the button, which says how many, there are at most 6, from one date or from two dates in the same poses, and only my own are accepted.

B27. As a person, I want only the photos, poses and dates sent. Done when: the request holds no name, email, date of birth, weight, health answer, formula version or file name.

B28. As a person, I want to see the review. Done when: it gives a body fat range labelled rough, stronger and less developed muscle groups, what changed between two dates, and what makes the photos hard to compare.

B29. As a person, I want a safe review. Done when: its instructions forbid judging looks, diagnosis, calorie advice and goal suggestions, and the answer is never used in a calculation or sent to the coach.

B30. As a person whose photos may show a low weight, I want a kind answer. Done when: a review that says so, or that Claude refuses, shows one neutral message without any estimate, and saves nothing.

B31. As a person, I want no nonsense saved. Done when: an incomplete or invalid answer shows a clear message, and each request is sent once.

B32. As the owner, I want photo reviews inside the AI budget. Done when: the images are reserved at Anthropic's documented cost before the request, on top of its text and longest answer.

B33. As a person, I want to read reviews again and delete them. Done when: each is saved with its dates, only my own show, and deleting a photo deletes the reviews that used it, also one that is still being made.

B34. As a person who only tracks, I want no review. Done when: the button, the consent and saved reviews don't show, and the server refuses a review and the consent.

### Muscle map

B35. As a person, I want to see which muscle groups I trained in the last 7 days. Done when: each of the 13 groups has a number of sets for today and the six days before, in my timezone.

B36. As a person, I want sets counted fairly. Done when: a set counts one for the exercise's main group and one half for each helping group.

B37. As a person, I want the starter exercises grouped already. Done when: each has a main group, and helping groups where they apply.

B38. As a person, I want to group my own exercises. Done when: I can choose a main group when I add one and later, and nobody can change a starter exercise or someone else's.

B39. As a person, I want to know what the map leaves out. Done when: my own exercises without a group are listed as "Not grouped".

B40. As a person, I want to see and tap the figure. Done when: its front and back stand side by side, and tapping a group shows its sets, the last day trained and the exercises.

B41. As a person, I want to read the colours. Done when: one green scale has a key, and grey means no sets.

B42. As a person who can't use the drawing, I want the same figures. Done when: a list with all of them is always there, works by keyboard and screen reader, and stands alone if the drawing can't load. Nothing moves.

B43. As a person on a slow connection, I want the drawing only where it shows. Done when: it is a separate file that other screens and parts never load.

B44. As a person, I want to know that it isn't me. Done when: the screen says that it is a general figure and not my own shape.

### All five

B45. As a person, I want plain wording, so that no figure judges me. Done when: nothing here counts streaks, praises losing weight, or uses red or green to mean good or bad.

B46. As the owner, I want photos to survive a deploy. Done when: `docs/architecture.md` says how to add a private bucket in Laravel Cloud, and using it changes only settings.

## Implementation Decisions

### Dependencies

Only `league/flysystem-aws-s3-v3`, approved with the brief, and `body-muscles`, which the owner chose on 2026-12-23. The brief's `three`, `@types/three` and `@react-three/fiber` are not needed.

### Activity level texts

| Level         | Factor | Text                                                                         |
| :------------ | :----- | :--------------------------------------------------------------------------- |
| `sitting`     | 1.4    | Mostly sitting: desk job, 0 to 2 workouts a week                             |
| `light`       | 1.6    | Light: desk job with 3 to 5 workouts a week, or on your feet part of the day |
| `active`      | 1.8    | Active: on your feet most of the day, or part of it with 6 to 7 workouts     |
| `very_active` | 2.0    | Very active: physical job, or long hard training most days                   |

They follow proposal 5 in [the evidence](../../docs/research/calculation-evidence.md). They are radio buttons, because a phone cuts these texts off in a closed list.

### Body numbers

They live in `app/Guidance` with the other formulas, take figures and return figures, and nothing that sets a target reads them.

**BMI** = kg ÷ m². Categories by the WHO, for [low](https://www.who.int/data/nutrition/nlis/info/malnutrition-in-women) and [high](https://www.who.int/news-room/fact-sheets/detail/obesity-and-overweight) weights: underweight below 18.5, healthy range from 18.5, overweight from 25, obesity from 30.

**Ideal weight** = base + step × inches over 5 feet:

| Formula         | Male, kg    | Female, kg  | Made from                                  |
| :-------------- | :---------- | :---------- | :----------------------------------------- |
| Hamwi (1964)    | 48.0 + 2.7  | 45.5 + 2.2  | A rule of thumb for diets, first in pounds |
| Devine (1974)   | 50.0 + 2.3  | 45.5 + 2.3  | Estimates for dosing a medicine            |
| Robinson (1983) | 52.0 + 1.9  | 49.0 + 1.7  | Insurance tables of 1959                   |
| Miller (1983)   | 56.2 + 1.41 | 53.1 + 1.36 | Insurance tables of 1983                   |

- Devine, Robinson and Miller were checked against [Pai and Paloucek 2000](https://pubmed.ncbi.nlm.nih.gov/10981254/), read in a [copy](https://pdfcoffee.com/ibw-pdf-free.html) because the publisher's page couldn't be opened.
- That paper doesn't cover Hamwi. The metric version was checked against two calculators, [calculator.net](https://www.calculator.net/ideal-weight-calculator.html) and [Omni](https://www.omnicalculator.com/health/ideal-weight). The original is in pounds (106 + 6 for men, 100 + 5 for women), and the metric one is rounded, so results differ by a few tenths of a kilogram: 77.7 instead of 77.3 kg for a man of 180 cm.
- They start at 5 feet. Only Robinson's authors describe going below it.

**Muscular potential** = height in cm − 100, in kg at about 5% body fat, by [Martin Berkhan](https://leangains.com/maximum-muscular-potential-of-drug-free-athletes-updated-dec-31st/). Other weights keep the lean mass: weight × 0.95 ÷ (1 − body fat).

- He gives 5 to 6% body fat. This spec uses 5%, as the brief does.
- He made it for men, from competitors, and finds it best from 170 to 190 cm. His own table ends at 160 cm, so below that there is no figure.

**Expected values**, before rounding for display:

| Person                | Hamwi | Devine | Robinson | Miller |  BMI | Potential at 5/10/15% |
| :-------------------- | ----: | -----: | -------: | -----: | ---: | :-------------------- |
| Male, 180 cm, 80 kg   |  77.3 |   75.0 |     72.6 |   71.5 | 24.7 | 80.0 / 84.4 / 89.4    |
| Female, 165 cm, 62 kg |  56.4 |   56.9 |     57.4 |   59.8 | 22.8 | none                  |

**Example macros:** calories are those of a new maintenance, cut or bulk goal today, so they include the calorie floor, the cut limit and maintenance from own logs. Splits are shares of calories, with 4 kcal per gram of protein and carbs and 9 per gram of fat. Protein and fat are rounded, and carbs take the rest, rounded up.

| Split         | Protein | Fat | Carbs |
| :------------ | ------: | --: | ----: |
| Moderate carb |     30% | 35% |   35% |
| Lower carb    |     40% | 40% |   20% |
| Higher carb   |     30% | 20% |   50% |

### Photos

- **Poses:** front, side and back relaxed; front and back double biceps; front lat spread; side chest; side triceps; legs front; legs back.
- **Record:** person, date, pose, path, width and height, with a random UUID as its id. One per person, date and pose.
- **Files** are on Laravel's default disk, in a folder for each person. Nothing makes a public or temporary address, and the local disk's own file route is off.
- **Order:** a new photo's file is written before its record and removed if the record fails. When a file can't be deleted, its record stays. Both hold the person's lock, and so does deleting an account, which deletes the person's whole folder.
- **Images** are read and written with PHP's GD extension. The browser shrinks a photo before sending it, because PHP often accepts only 2 MB for a file.

### Photo review

- **Model** and prices: the coach's, in `config/coach.php`. Effort medium, at most 6,000 output tokens, a 120-second timeout, one attempt.
- **Consent** is a time on the profile, apart from the coach's. `CoachAccess` checks one or the other, depending on what is asked for. Anthropic [deletes requests within 30 days](https://privacy.claude.com/en/articles/7996866-how-long-do-you-store-my-organization-s-data), and keeps flagged ones for up to 2 years.
- **Image cost** is [⌈width ÷ 28⌉ × ⌈height ÷ 28⌉ tokens](https://platform.claude.com/docs/en/build-with-claude/vision). The largest stored photo costs 3,364, which is below the size at which Anthropic shrinks images for this model.
- **Two dates** send only the poses that both have, at most three. The body fat range and muscle groups then describe the later date.
- **A valid answer** has a body fat range from 3 to 60% at least 3 points wide, muscle groups from the list below, and short texts.

### Muscle groups

Chest, shoulders, biceps, triceps, forearms, upper back, lats, lower back, abs, glutes, quads, hamstrings, calves.

- **Main and helping groups** are columns on the exercise. Which exercise trains what, and counting a helping group as half a set, are judgement calls.
- **The scale's steps** (under 5, 5 to 9.5, 10 to 14.5, 15 or more sets) are a judgement call too. They describe and don't advise.
- **The figure** is the front and back drawing of [Body Muscles](https://github.com/vulovix/body-muscles) (Apache 2.0). The owner chose it on 2026-12-23 instead of the brief's 3D figure, so nothing turns.
- **Our colours, its shapes.** Its own scale runs from yellow to red, which would break B45. We take only the shapes and draw them ourselves.
- **What fits no group**, such as knees and inner thighs, stays plain. The shape that the library calls upper lats lies over the shoulder blade, so it counts as upper back.

## Out of Scope

Body fat as an input to targets, a 3D body made from photos, sharing photos, and reminders.
