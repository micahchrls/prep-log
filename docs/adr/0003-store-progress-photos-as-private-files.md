# Store progress photos as private files

Progress photos are files on Laravel's default disk, with a record in the database. Every photo is opened through the app, which finds it through its owner. We gave up direct links to the storage, which would be faster, because such a link works for anyone who has it.

## Considered options

- **Temporary links to the bucket:** rejected because a link still opens the photo after signing out, and for anyone it is shared with, until it runs out.
- **Photos in the database:** rejected because they would fill the database and its backups. One transaction for both would have been simpler.
- **Encrypting each file:** left out. The bucket is private, and the app would hold the key beside it.

## Consequences

- **Each photo costs a request to the app**, and browsers may not keep it (`no-store`), so it loads again on every visit. That suits one person's photos.
- **The original is never kept.** The server draws a new JPEG of at most 1,600 pixels, which removes the place, the camera and anything hidden in the file. A sharper photo can't be recovered.
- **Files and records can't share a transaction.** `AddPhoto`, `DeletePhoto` and `DeleteAccount` keep them in step, so nothing else may create or delete a photo, or a person. If the app stops at the wrong moment, a file can stay without a record. Deleting the account removes it, because that deletes the whole folder.
- **Production needs a private bucket**, because Laravel Cloud loses files on disk at each deploy. Only settings change: see "Photo storage" in [the architecture](../architecture.md).
- **A database backup holds no photos.** Restoring an older one can bring back records whose files are gone. Those photos then don't open, and can be deleted.
