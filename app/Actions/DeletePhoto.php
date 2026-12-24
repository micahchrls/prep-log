<?php

namespace App\Actions;

use App\Models\ProgressPhoto;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DeletePhoto
{
    /**
     * Delete a person's photo with its file and the reviews that used it. When the file can't be deleted, the record stays and this returns false.
     */
    public function handle(User $user, string $id): bool
    {
        return DB::transaction(function () use ($user, $id): bool {
            $user->lockForChange();
            /** @var ProgressPhoto $photo */
            $photo = $user->progressPhotos()->findOrFail($id);

            if (! Storage::delete($photo->path)) {
                return false;
            }

            // They describe the photo, so they go with it.
            $photo->reviews()->get()->each->delete();
            $photo->delete();

            return true;
        });
    }
}
