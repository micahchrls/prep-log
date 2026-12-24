# Plan: muscle map (#67)

Spec: `intent/body-insights/spec.md`, B35 to B45.

## Changes, in order

1. **Tests** in `tests/Unit/Guidance/MuscleSetsTest.php`, `tests/Feature/MuscleMapTest.php` and `tests/Feature/ExerciseGroupTest.php`.
2. **Columns** `main_group` and `helping_groups` on `exercises`. The migration fills them for the 39 starter exercises.
3. **`app/Guidance/MuscleSets`** adds up sets for each group. **`app/Models/MuscleMap`** reads a person's sets and passes them to it.
4. **`PUT exercises/{exercise}`** sets the main group of one's own exercise. Adding one takes an optional group.
5. **The list** on Overview, which does the whole job: every group with its sets, last day and exercises, the key, and one's own exercises with a choice of group.
6. **The drawing** in `muscle-drawing.tsx`, front and back, from the shapes of `body-muscles`. It loads as a separate file with Overview. If it fails, the list stays.
7. **Docs:** glossary, architecture and spec.

## Tests that prove it

- **Counting:** one for main, half for helping, the first and last day of the seven, and the person's timezone.
- **Starter exercises:** each has a main group, and no group twice.
- **Own exercises:** choosing a group when adding and later, and "not found" for a starter exercise or someone else's.
- **Tracking only:** no muscle figures in any response.
- **In the app:** tapping every group, the colours in light and dark, the list without the drawing, and which screens load it.

## Changed on the way

A 3D figure made of stretched spheres came first, with three.js. The owner then chose the `body-muscles` drawing, so the figure and its three packages went. The drawing needs no turning, WebGL or motion, and is 8 KB instead of 248 KB compressed.

## Risks

- **A small, new library** (version 1.0.0, one author). We use only its shapes, which are data, so it could be replaced in one file.
- **No starter exercise trains abs mainly.** The group stays grey until someone groups an exercise of their own.
