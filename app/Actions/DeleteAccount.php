<?php

namespace App\Actions;

use App\Models\ProgressPhoto;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class DeleteAccount
{
    /**
     * Delete a person with everything of theirs, including photo files, or stop and keep the account.
     */
    public function handle(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $user->lockForChange();
            // Read again, because signing out afterwards still saves the first one.
            User::query()->whereKey($user->id)->first()?->delete();

            // Last, so that a problem with the records is found while the files are still there.
            if (! Storage::deleteDirectory(ProgressPhoto::folderOf($user))) {
                throw ValidationException::withMessages([
                    'password' => __('Your photos couldn\'t be deleted, so your account is still here. Try again later.'),
                ]);
            }
        });
    }
}
