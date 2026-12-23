# Plan: progress photos (#65)

Spec: `intent/body-insights/spec.md`, B14 to B23, B45 and B46, and the Photos part of B4 and B5. The review of photos by AI is #66.

## Changes, in order

1. **Tests** in `tests/Feature/ProgressPhotoTest.php`, `tests/Feature/ProgressPhotoFilesTest.php`, `tests/Feature/DeletePhotosWithAccountTest.php` and `tests/Feature/DeleteEverythingWithPhotosTest.php`. Their photos are drawn in code by `tests/Support/PlaceholderPhoto.php`.
2. **Table** `progress_photos` with a random UUID, and the `PhotoPose` enum.
3. **`app/Photos/StoredImage`** turns the bytes of a JPEG, PNG or WebP into a new, upright JPEG of at most 1,600 pixels.
4. **Actions:** `AddPhoto`, `DeletePhoto` and `DeleteAccount`, which hold the person's lock and keep files and records in step. `DeleteAccount` replaces the direct deletes in the profile settings and the demo seeder.
5. **`ProgressPhotoController`** adds, serves and deletes. It finds photos through their owner, so someone else's gives not found.
6. **Settings:** the local disk stops serving files by itself. `league/flysystem-aws-s3-v3` makes the bucket possible.
7. **Screens:** the Photos part of Body, with a form that shrinks the photo first, a comparison and a gallery by date.
8. **Docs:** bucket steps in `docs/architecture.md`, ADR 0003, glossary and spec.

## Tests that prove it

- **Privacy:** another person, a guest and an unverified person can't open or delete a photo, the response may not be stored, and no route serves the file's path.
- **Files:** the three types, wrong content, size and pixel limits, all eight orientations, no metadata left, and the size of the result.
- **In step:** no file without a record and no record without a file, when either fails.
- **Deleting an account** deletes its files and nobody else's, and stops with a message when they can't be deleted.

## Risks

- **`DeleteEverythingTest` fails from here on.** It lists every table that may be empty, and `progress_photos` is new. Existing tests aren't edited, so it stays red until the owner adds the lines. `DeleteEverythingWithPhotosTest` makes the same check with photos.
- **Memory.** A decoded photo needs 4 bytes a pixel, so photos over 16 million pixels are refused before they are opened.
- **Uploads in production.** Laravel Cloud doesn't document its upload limit, so the browser shrinks photos to well below 2 MB.
