<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\GoalType;
use Carbon\CarbonImmutable;
use Database\Factories\GoalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $user_id
 * @property GoalType $type
 * @property CarbonImmutable $started_on
 * @property CarbonImmutable|null $ended_on the first day it no longer applies
 * @property float $starting_weight_kg
 * @property-read Target|null $currentTarget
 */
#[Fillable(['type', 'started_on', 'ended_on', 'starting_weight_kg'])]
class Goal extends Model
{
    /** @use HasFactory<GoalFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Target, $this>
     */
    public function targets(): HasMany
    {
        return $this->hasMany(Target::class);
    }

    /**
     * The latest target. Of several on one day, the last one saved counts.
     *
     * @return HasOne<Target, $this>
     */
    public function currentTarget(): HasOne
    {
        return $this->hasOne(Target::class)->ofMany(['effective_on' => 'max', 'id' => 'max']);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => GoalType::class,
            'started_on' => DateOnly::class,
            'ended_on' => DateOnly::class,
            'starting_weight_kg' => 'float',
        ];
    }
}
