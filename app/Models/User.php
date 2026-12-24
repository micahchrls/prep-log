<?php

namespace App\Models;

use App\Enums\GoalType;
use App\Guidance\BodyFigures;
use App\Guidance\FastLoss;
use App\Guidance\IntakeReport;
use App\Guidance\LiftSeries;
use App\Guidance\OwnMaintenance;
use App\Guidance\TargetHistory;
use App\Guidance\WeighInSeries;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Profile|null $profile
 * @property-read Goal|null $activeGoal
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    public const int MAX_KEY_LIFTS = 6;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * The person's body details, missing until they finish set-up.
     *
     * @return HasOne<Profile, $this>
     */
    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }

    /**
     * @return HasMany<WeighIn, $this>
     */
    public function weighIns(): HasMany
    {
        return $this->hasMany(WeighIn::class);
    }

    /**
     * @return HasMany<AiRequest, $this>
     */
    public function aiRequests(): HasMany
    {
        return $this->hasMany(AiRequest::class);
    }

    /**
     * The conversation with the coach.
     *
     * @return HasMany<CoachMessage, $this>
     */
    public function coachMessages(): HasMany
    {
        return $this->hasMany(CoachMessage::class);
    }

    /**
     * @return HasMany<FoodEntry, $this>
     */
    public function foodEntries(): HasMany
    {
        return $this->hasMany(FoodEntry::class);
    }

    /**
     * @return HasMany<LiftSet, $this>
     */
    public function liftSets(): HasMany
    {
        return $this->hasMany(LiftSet::class);
    }

    /**
     * @return HasMany<ProgressPhoto, $this>
     */
    public function progressPhotos(): HasMany
    {
        return $this->hasMany(ProgressPhoto::class);
    }

    /**
     * @return HasMany<PhotoReview, $this>
     */
    public function photoReviews(): HasMany
    {
        return $this->hasMany(PhotoReview::class);
    }

    /**
     * The exercises the person added. Exercise::availableTo() includes the starter ones.
     *
     * @return HasMany<Exercise, $this>
     */
    public function exercises(): HasMany
    {
        return $this->hasMany(Exercise::class);
    }

    /**
     * The exercises the person's strength is judged by.
     *
     * @return BelongsToMany<Exercise, $this>
     */
    public function keyLifts(): BelongsToMany
    {
        return $this->belongsToMany(Exercise::class, 'key_lifts')->withTimestamps();
    }

    /**
     * @return HasMany<Measurement, $this>
     */
    public function measurements(): HasMany
    {
        return $this->hasMany(Measurement::class);
    }

    /**
     * @return HasMany<Goal, $this>
     */
    public function goals(): HasMany
    {
        return $this->hasMany(Goal::class);
    }

    /**
     * The goal without an end date. The database allows only one.
     *
     * @return HasOne<Goal, $this>
     */
    public function activeGoal(): HasOne
    {
        return $this->hasOne(Goal::class)->whereNull('ended_on');
    }

    /**
     * What the person's targets are worked out from today, or null without any weigh-in.
     *
     * The weight is the 7-day average, or the latest weigh-in when the last seven days have none.
     */
    public function bodyFigures(): ?BodyFigures
    {
        $today = $this->profile->today();
        $weightKg = $this->weighIns()->where('date', '>', $today->subDays(7)->toDateString())->avg('weight_kg')
            ?? $this->weighIns()->latest('date')->first()?->weight_kg;

        return $weightKg === null ? null : $this->profile->bodyFigures((float) $weightKg);
    }

    /**
     * Whether this person is on a cut that is no longer safe. It holds on any day, without waiting for a check-in.
     */
    public function shouldStopCut(): bool
    {
        return $this->activeGoal?->type === GoalType::Cut && $this->bodyFigures()?->isUnderweight() === true;
    }

    /**
     * The warning about losing over 1% a week. It holds on any day and counts weigh-ins from before the goal as well.
     *
     * @return array{weeklyRate: float, isBelowTarget: bool, suggestsRaise: bool}|null
     */
    public function fastLossWarning(): ?array
    {
        $today = $this->profile->today();
        $weighIns = $this->weighInSeries($today->subDays(21));
        $report = new IntakeReport($this->dailyIntake($today->subDays(7)), $weighIns, $this->targetHistory());
        $lastWeek = array_filter(
            $report->daysFrom($today->subDays(7)),
            fn (array $day): bool => $day['date'] < $today->toDateString() && $day['targetCalories'] !== null,
        );

        $fastLoss = FastLoss::from(
            $weighIns->lastWeekChange($today),
            array_sum(array_column($lastWeek, 'calories')),
            array_sum(array_column($lastWeek, 'targetCalories')),
            $weighIns->lastWeekChange($today->subWeek()),
        );

        return $fastLoss === null ? null : [
            'weeklyRate' => round($fastLoss->weeklyRate, 2),
            'isBelowTarget' => $fastLoss->isBelowTarget,
            // Without a goal there is no target to raise.
            'suggestsRaise' => $fastLoss->suggestsRaise && $this->activeGoal !== null,
        ];
    }

    /**
     * Maintenance calories worked out from the last two weeks of logs, or null when they hold too little data.
     */
    public function ownMaintenance(BodyFigures $body): ?OwnMaintenance
    {
        $today = $this->profile->today();
        $from = $today->subDays(14);

        return OwnMaintenance::from(
            array_map(fn (array $day): float => $day['calories'], $this->dailyIntake($from)),
            $this->weighInSeries($from),
            $today,
            $body->maintenanceCalories(),
        );
    }

    /**
     * The person's weigh-ins from a date on, or all of them.
     */
    public function weighInSeries(?CarbonImmutable $from = null): WeighInSeries
    {
        return new WeighInSeries($this->weighIns()
            ->when($from, fn ($query) => $query->where('date', '>=', $from->toDateString()))
            ->get()
            ->mapWithKeys(fn (WeighIn $weighIn): array => [$weighIn->date->toDateString() => $weighIn->weight_kg])
            ->all());
    }

    /**
     * Each weigh-in from a date on, with the 7-day average for its own date.
     *
     * @return list<array{id: int, date: string, weightKg: float, average: float}>
     */
    public function weightPoints(WeighInSeries $series, CarbonImmutable $from): array
    {
        return array_values($this->weighIns()
            ->where('date', '>=', $from->toDateString())
            ->orderBy('date')
            ->get()
            ->map(fn (WeighIn $weighIn): array => [
                'id' => $weighIn->id,
                'date' => $weighIn->date->toDateString(),
                'weightKg' => $weighIn->weight_kg,
                'average' => round((float) $series->sevenDayAverage($weighIn->date), 1),
            ])
            ->all());
    }

    /**
     * How strong the person was at an exercise over time.
     */
    public function liftSeries(Exercise $exercise): LiftSeries
    {
        return LiftSeries::fromSets(
            array_values($this->liftSets()->where('exercise_id', $exercise->id)->get()
                ->map(fn (LiftSet $set): array => [
                    'date' => $set->date->toDateString(),
                    'weightKg' => $set->weight_kg,
                    'reps' => $set->reps,
                ])->all()),
            $exercise->is_bodyweight ? $this->weighInSeries() : null,
        );
    }

    /**
     * Calories and protein eaten on each day with food, from a date on or since the first entry.
     *
     * @return array<string, array{calories: float, protein: float}> by Y-m-d date
     */
    public function dailyIntake(?CarbonImmutable $from = null): array
    {
        return $this->foodEntries()
            ->when($from, fn ($query) => $query->where('date', '>=', $from->toDateString()))
            ->get()
            ->groupBy(fn (FoodEntry $entry): string => $entry->date->toDateString())
            ->map(fn (Collection $entries): array => [
                'calories' => round((float) $entries->sum('calories'), 1),
                'protein' => round((float) $entries->sum('protein'), 1),
            ])
            ->all();
    }

    /**
     * The targets of all the person's goals. Empty for someone tracking only, who sees none.
     */
    public function targetHistory(): TargetHistory
    {
        return new TargetHistory($this->profile->tracking_only ? [] : array_values($this->goals()
            ->with(['targets' => fn ($query) => $query->orderBy('effective_on')->orderBy('id')])
            ->orderBy('started_on')->orderBy('id')
            ->get()
            ->map(fn (Goal $goal): array => [
                'from' => $goal->started_on->toDateString(),
                'until' => $goal->ended_on?->toDateString(),
                'targets' => array_values($goal->targets->map(fn (Target $target): array => [
                    'from' => $target->effective_on->toDateString(),
                    'macros' => $target->macros(),
                ])->all()),
            ])
            ->all()));
    }

    /**
     * Inside a transaction, wait for any other change to this person's goal, targets, profile or photos, then read them afresh.
     */
    public function lockForChange(): void
    {
        self::query()->whereKey($this->id)->lockForUpdate()->first();

        $this->unsetRelations();
    }
}
