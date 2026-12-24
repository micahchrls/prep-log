<?php

namespace App\Actions;

use App\Models\ProgressPhoto;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DeletePhoto
{
    /**
     * Delete a person's photo with its file. When the file can't be deleted, the record stays and this returns false.
     */
    public function handle(User $user, string $id): bool
    {
        return DB::transaction(function () use ($user, $id): bool {
            $user->lockForChange();
            /** @var ProgressPhoto $photo */
            $photo = $user->progressPhotos()->findOrFail($id);

            return Storage::delete($photo->path) && $photo->delete() === true;
        });
    }
}
