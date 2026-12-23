# Plan: matte green colours, larger controls and clear warnings (#49)

Ticket: [#49](https://github.com/micahchrls/prep-log/issues/49). Its colour table is the source for `resources/css/app.css`.

## Acceptance criteria

- [x] Light, dark and "match my device" all use the new colours on every screen, including sign-in, settings and the home page
- [x] Text has a contrast of at least 4.5:1, and input borders, chart lines and focus rings at least 3:1, in both modes
- [x] On a 375-pixel screen, buttons, inputs, selects, and edit and delete controls are at least 44 pixels high, and nothing scrolls sideways
- [x] Safety warnings can be told apart without colour
- [x] Delete and error styles are still clearly different from normal buttons
- [x] No new dependency
- [x] Checked in the running app in light and dark, on phone and desktop widths
- [x] No existing test is edited without the owner's approval

## Changes, in order

1. **`tests/Unit/ColourContrastTest.php`** fails first. It reads `app.css`, checks the ticket's colours, and works out the contrast of every pair of colours the app puts together.
2. **`app.css`:** the ticket's colours, a warning colour set, and matching values for what the ticket doesn't list (hover, muted and delete colours). `app.blade.php` sets the same page background before the styles load.
3. **Controls:** 44 pixels in `ui/button`, `ui/input`, `native-select`, the code boxes, checkbox rows, folded sections, the period picker, menus, and the close buttons of dialogs and sheets. Edit and delete get a gap.
4. **Focus rings** use the ring colour in full. At half strength they fall below 3:1.
5. **Surfaces:** boxes, tables, dialogs, menus and the bottom bar use the card colour, now that the page is grey.
6. **Warnings:** `Alert` gets a `warning` variant: a thick border, an icon and a heading. The stop advice, the fast-loss warning and the low-weight warning on the Goal screen use it. Their wording stays.
7. **Meaning:** "sent" messages lose their green text, and the target line on charts is dashed in the text colour, not orange. Links are green and underlined.

## Risks

- **The low-weight warning on the Goal screen has no heading.** Adding one would change its wording, which needs the owner's decision. It gets the style and the icon.
- **The week-by-week table on Trends** still scrolls sideways inside its own box on phones. #51 turns it into a list.
- **A screen that sets its own colours** would keep the old ones. A search for fixed colours and a check of every screen cover this.
