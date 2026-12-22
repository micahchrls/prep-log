<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\GoalType;
use App\Enums\SuggestionDecision;
use App\Guidance\Rules;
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
 * @property-read CheckIn|null $latestCheckIn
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
     * Judged check-ins only. Others aren't saved.
     *
     * @return HasMany<CheckIn, $this>
     */
    public function checkIns(): HasMany
    {
        return $this->hasMany(CheckIn::class);
    }

    /**
     * @return HasOne<CheckIn, $this>
     */
    public function latestCheckIn(): HasOne
    {
        return $this->hasOne(CheckIn::class)->ofMany(['date' => 'max', 'id' => 'max']);
    }

    /**
     * Settle a suggestion that still waits, because what it was based on has changed.
     */
    public function expireSuggestion(): void
    {
        $this->checkIns()->whereNotNull('calories')->whereNull('decision')->update([
            'decision' => SuggestionDecision::Expired,
            'decided_at' => now(),
        ]);
    }

    /**
     * The day the wait after the last judged check-in ends, or null before the first one, which target changes don't
     * delay.
     */
    public function checkInWaitEndsOn(): ?CarbonImmutable
    {
        return $this->latestCheckIn?->date
            ->max($this->currentTarget->effective_on ?? $this->started_on)
            ->addDays(Rules::CHECK_IN_INTERVAL_DAYS);
    }

    /**
     * The first day the next check-in can be judged. An unsafe cut can be told to switch sooner.
     */
    public function nextCheckInOn(): CarbonImmutable
    {
        $first = $this->started_on->addDays(Rules::FIRST_CHECK_IN_DAYS);

        return $first->max($this->checkInWaitEndsOn() ?? $first);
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
