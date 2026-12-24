# Plan: AI photo review (#66)

Spec: `intent/body-insights/spec.md`, B24 to B34 and B45.

## Changes, in order

1. **Tests** in `tests/Feature/PhotoReviewTest.php`, `tests/Feature/PhotoReviewConsentTest.php` and `tests/Feature/PhotoReviewBudgetTest.php`, all with fake answers. `DeleteEverythingWithPhotosTest` gets a review.
2. **Tables:** `photo_reviews`, the photos each one used, and `profiles.photo_review_consented_at`.
3. **`MuscleGroup`** enum, which #67 uses too.
4. **`CoachAccess::forPhotoReview()`** checks the key and the separate consent. **`AiBudget::reserve()`** also takes image tokens.
5. **`PhotoReviewAgent`** holds the instructions and the answer's format. **`ReviewPhotos`** checks access and the choice of photos, reserves the cost, sends one request, checks the answer and saves it.
6. **`DeletePhoto`** deletes the reviews that used the photo.
7. **Routes** for the consent, a review and deleting one.
8. **Screens** on Photos: the consent, the choice of photos with a button that names them, and saved reviews.
9. **Docs:** ADR 0004, architecture, glossary and spec.

## Tests that prove it

- **Consent:** neither consent turns on the other, and nothing is sent without one, without a key, or by opening the screen.
- **What is sent:** the photos, poses and dates, and none of the person's name, email, date of birth, weight, height or file paths. One attempt only.
- **Which photos:** at most 6, one date or two with the same poses, only one's own.
- **Answers:** a good one is saved and shown. A refusal or "not suitable" gives the neutral message, invalid ones a clear one, and none of these are saved.
- **Cost:** the reservation covers every image by the documented rule, and is made before the request.
- **Deleting:** a photo takes its reviews with it, also when it goes during the review.
- **Tracking only:** refused by the server, and nothing about reviews in the response.
- **No calculation:** the coach's data never holds a review.

## Risks

- **No real call was made.** There is no API key, so whether Claude follows the instructions and the format with real photos is unproven until the owner tries it.
- **Time.** A review may take 120 seconds. Laravel Cloud's request limit isn't documented, as for the coach.

## Changed on the way

`DeleteEverythingTest` lists every table that may be empty. With the owner's approval on 2026-12-24, it now makes a photo review too, for `photo_reviews` and `photo_review_photo`.
