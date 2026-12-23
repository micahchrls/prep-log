<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\ActivityLevel;
use App\Enums\Formula;
use App\Guidance\BodyFigures;
use Carbon\CarbonImmutable;
use Database\Factories\ProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The body details a person's targets are calculated from. Account details stay on the user.
 *
 * @property int $id
 * @property int $user_id
 * @property CarbonImmutable $date_of_birth
 * @property float $height_cm
 * @property Formula $formula
 * @property ActivityLevel $activity_level
 * @property string $timezone
 * @property bool $tracking_only
 * @property CarbonImmutable|null $coach_consented_at null until the person agrees, and again after withdrawing
 * @property CarbonImmutable|null $photo_review_consented_at the same for photo reviews, which the coach's consent doesn't cover
 */
#[Fillable(['date_of_birth', 'height_cm', 'formula', 'activity_level', 'timezone', 'tracking_only', 'coach_consented_at', 'photo_review_consented_at'])]
class Profile extends Model
{
    /** @use HasFactory<ProfileFactory> */
    use HasFactory;

    /**
     * Today's date in a timezone, as midnight UTC so that it compares with stored dates.
     */
    public static function todayIn(string $timezone): CarbonImmutable
    {
        return CarbonImmutable::parse(now($timezone)->toDateString());
    }

    /**
     * Today's date for this person.
     */
    public function today(): CarbonImmutable
    {
        return self::todayIn($this->timezone);
    }

    /**
     * The lowest calorie target this person may have.
     */
    public function calorieFloor(): int
    {
        return $this->formula->calorieFloor();
    }

    /**
     * What targets are worked out from today, at a given weight.
     */
    public function bodyFigures(float $weightKg): BodyFigures
    {
        return new BodyFigures(
            $this->formula,
            $this->activity_level,
            $this->height_cm,
            (int) $this->date_of_birth->diffInYears($this->today()),
            $weightKg,
        );
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_of_birth' => DateOnly::class,
            'height_cm' => 'float',
            'formula' => Formula::class,
            'activity_level' => ActivityLevel::class,
            'tracking_only' => 'boolean',
            'coach_consented_at' => 'immutable_datetime',
            'photo_review_consented_at' => 'immutable_datetime',
        ];
    }
}
