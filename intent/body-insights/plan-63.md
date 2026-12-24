# Plan: clearer activity levels (#63)

Spec: `intent/body-insights/spec.md`, B1 to B3. This branch also adds the brief and the spec for all five tickets.

## Changes, in order

1. **Tests** in `tests/Feature/ActivityLevelTest.php`.
2. **`ActivityLevel::description()`** holds each text, and `ActivityLevel::options()` lists value and text for the screens. Set-up and Settings send it as `activityLevels`. The texts sit next to the levels they describe, and a test can read them.
3. **`body-detail-fields`** shows the levels as radio buttons, because a closed list cuts these texts off on a phone. Below them it says what a workout is and that check-ins correct a wrong choice.

## Tests that prove it

- B1: both screens send the four values with their texts, and the factors are unchanged.
- B2: seen in the app at 375 px and desktop widths, in light and dark.
- B3: saving another level leaves the current target alone.

## Risks

- **An unknown level** can't be sent by the form and is refused by the existing validation.
