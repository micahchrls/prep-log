<?php

namespace App\Actions;

use App\Enums\PhotoPose;
use App\Models\ProgressPhoto;
use App\Models\User;
use App\Photos\StoredImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/** Stores a photo and its record, or neither. */
class AddPhoto
{
    public function handle(User $user, string $date, PhotoPose $pose, UploadedFile $file): ProgressPhoto
    {
        $image = StoredImage::from($file->getRealPath());
        // Not from the record's id, so that nothing sent to the browser says where the file is.
        $path = ProgressPhoto::folderOf($user).'/'.Str::uuid().'.jpg';

        try {
            return DB::transaction(function () use ($user, $date, $pose, $image, $path): ProgressPhoto {
                $user->lockForChange();
                // The account may have been deleted while this waited, and its folder with it.
                User::query()->findOrFail($user->id);
                $this->checkRoom($user, $date, $pose);

                if (! Storage::put($path, $image->bytes)) {
                    throw ValidationException::withMessages(['photo' => __('The photo couldn\'t be saved. Try again.')]);
                }

                return $user->progressPhotos()->create([
                    'date' => $date,
                    'pose' => $pose,
                    'path' => $path,
                    'width' => $image->width,
                    'height' => $image->height,
                ]);
            });
        } catch (Throwable $exception) {
            Storage::delete($path);

            throw $exception;
        }
    }

    private function checkRoom(User $user, string $date, PhotoPose $pose): void
    {
        if ($user->progressPhotos()->where('date', $date)->where('pose', $pose)->exists()) {
            throw ValidationException::withMessages([
                'pose' => __('You already have a photo of this pose on this date. Delete it first to replace it.'),
            ]);
        }

        if ($user->progressPhotos()->count() >= ProgressPhoto::MAX_PER_PERSON) {
            throw ValidationException::withMessages([
                'photo' => __('You have :max photos, which is the most you can keep. Delete one first.', ['max' => ProgressPhoto::MAX_PER_PERSON]),
            ]);
        }
    }
}
