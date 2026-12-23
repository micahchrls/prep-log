<?php

namespace App\Models;

use App\Enums\MuscleGroup;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * What Claude saw in a person's photos of one date, or of two. Only its owner reads it: no calculation uses it, and
 * the coach never gets it.
 *
 * @phpstan-type Result array{body_fat_low: int, body_fat_high: int, stronger: list<string>, less_developed: list<string>, changes: list<string>, hard_to_compare: list<string>}
 *
 * @property int $id
 * @property int $user_id
 * @property Result $result
 * @property-read Collection<int, ProgressPhoto> $photos
 */
#[Fillable(['result'])]
class PhotoReview extends Model
{
    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsToMany<ProgressPhoto, $this>
     */
    public function photos(): BelongsToMany
    {
        return $this->belongsToMany(ProgressPhoto::class, 'photo_review_photo');
    }

    /**
     * What the screen shows.
     *
     * @return array<string, mixed>
     */
    public function shown(): array
    {
        $result = $this->result;
        $labels = fn (array $groups): array => array_map(
            fn (string $group): string => MuscleGroup::from($group)->label(), $groups,
        );
        $photos = $this->photos->sortBy(fn (ProgressPhoto $photo): int => $photo->pose->order());

        return [
            'id' => $this->id,
            'dates' => $photos->map(fn (ProgressPhoto $photo): string => $photo->date->toDateString())->unique()->sort()->values(),
            'poses' => $photos->map(fn (ProgressPhoto $photo): string => $photo->pose->label())->unique()->values(),
            'bodyFat' => ['low' => $result['body_fat_low'], 'high' => $result['body_fat_high']],
            'stronger' => $labels($result['stronger']),
            'lessDeveloped' => $labels($result['less_developed']),
            'changes' => $result['changes'],
            'hardToCompare' => $result['hard_to_compare'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['result' => 'array'];
    }
}
