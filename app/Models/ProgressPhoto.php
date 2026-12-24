<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\PhotoPose;
use Carbon\CarbonImmutable;
use Database\Factories\ProgressPhotoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

/**
 * A photo of a person in one pose on one date. Its file is on the default disk.
 *
 * AddPhoto and DeletePhoto keep the file and the record in step, so don't create or delete one without them.
 *
 * @property string $id
 * @property int $user_id
 * @property CarbonImmutable $date
 * @property PhotoPose $pose
 * @property string $path never sent to the browser
 * @property int $width
 * @property int $height
 */
#[Fillable(['date', 'pose', 'path', 'width', 'height'])]
class ProgressPhoto extends Model
{
    /** @use HasFactory<ProgressPhotoFactory> */
    use HasFactory, HasUuids;

    public const int MAX_PER_PERSON = 500;

    /** Where the files of one person are. */
    public static function folderOf(User $user): string
    {
        return "progress-photos/{$user->id}";
    }

    /** Fully random, where Laravel's own would start with the time. */
    public function newUniqueId(): string
    {
        return (string) Str::uuid();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The reviews that used it. They go when it goes.
     *
     * @return BelongsToMany<PhotoReview, $this>
     */
    public function reviews(): BelongsToMany
    {
        return $this->belongsToMany(PhotoReview::class, 'photo_review_photo');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => DateOnly::class,
            'pose' => PhotoPose::class,
        ];
    }
}
