<?php

namespace App\Models;

use App\Casts\DateOnly;
use Carbon\CarbonImmutable;
use Database\Factories\LiftSetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One set of an exercise. For a bodyweight exercise the weight is what was added.
 *
 * @property int $id
 * @property int $user_id
 * @property int $exercise_id
 * @property CarbonImmutable $date
 * @property float $weight_kg
 * @property int $reps
 * @property float|null $rpe
 */
#[Fillable(['exercise_id', 'date', 'weight_kg', 'reps', 'rpe'])]
class LiftSet extends Model
{
    /** @use HasFactory<LiftSetFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Exercise, $this>
     */
    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => DateOnly::class,
            'weight_kg' => 'float',
            'rpe' => 'float',
        ];
    }
}
