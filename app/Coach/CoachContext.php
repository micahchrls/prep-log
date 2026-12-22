<?php

namespace App\Coach;

use App\Enums\CheckInResult;
use App\Models\Exercise;
use App\Models\FoodEntry;
use App\Models\Goal;
use App\Models\LiftSet;
use App\Models\Measurement;
use App\Models\Target;
use App\Models\User;
use App\Models\WeighIn;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * What the coach is told about a person. Everything sent about them besides their messages is chosen here, and the
 * consent screen names it. Never add a name, email, date of birth, health answer or formula version.
 */
class CoachContext
{
    private const DAYS = 28;

    public static function for(User $user): string
    {
        $today = $user->profile->today();
        $from = $today->subDays(self::DAYS - 1)->toDateString();
        $goal = $user->activeGoal;

        return implode("\n\n", [
            "Today: {$today->format('l')} {$today->toDateString()}",
            sprintf('Age: %d. Height: %s cm.', (int) $user->profile->date_of_birth->diffInYears($today), $user->profile->height_cm),
            $goal === null ? 'Goal: none chosen yet.' : self::goal($goal),
            self::section('Weigh-ins', self::weighIns($user, $from, $today)),
            self::section('Food', self::food($user, $from)),
            self::section('Lifts', self::lifts($user, $from)),
            self::section('Measurements', self::measurements($user, $from)),
        ]);
    }

    private static function goal(Goal $goal): string
    {
        $lines = [
            "Goal: {$goal->type->value}, started {$goal->started_on->toDateString()} at {$goal->starting_weight_kg} kg.",
            'Daily targets, each from its date on:',
            ...$goal->targets()->orderBy('effective_on')->orderBy('id')->get()
                ->map(fn (Target $target): string => "- {$target->effective_on->toDateString()}: ".self::macros($target->calories, $target->protein, $target->carbs, $target->fat)),
        ];

        $checkIn = $goal->latestCheckIn;

        if ($checkIn === null) {
            return implode("\n", [...$lines, 'Latest check-in: none yet.']);
        }

        $suggestion = $checkIn->suggestion();

        return implode("\n", [
            ...$lines,
            "Latest check-in: {$checkIn->date->toDateString()}, result {$checkIn->result->value}. Its reasons:",
            ...array_map(
                // The lowest target, be it the calorie floor or the cut limit, would give away the formula version.
                fn (string $reason): string => '- '.($checkIn->result === CheckInResult::AtFloor ? preg_replace('/, [\d,]+ kcal\./', '.', $reason) : $reason),
                $checkIn->reasons,
            ),
            ...$suggestion === null ? [] : [
                'It suggested '.self::macros($suggestion->calories(), $suggestion->protein, $suggestion->carbs, $suggestion->fat)
                    .'. Decision: '.($checkIn->decision->value ?? 'waiting').'.',
            ],
        ]);
    }

    /**
     * @return list<string>
     */
    private static function weighIns(User $user, string $from, CarbonImmutable $today): array
    {
        $series = $user->weighInSeries(CarbonImmutable::parse($from));
        $average = $series->sevenDayAverage($today);
        $rate = $series->weeklyRate($today);

        $lines = $user->weighIns()->where('date', '>=', $from)->orderBy('date')->get()->toBase()
            ->map(fn (WeighIn $weighIn): string => "- {$weighIn->date->toDateString()}: {$weighIn->weight_kg} kg")
            ->all();

        if ($average !== null) {
            $lines[] = sprintf('7-day average: %s kg', round($average, 1));
        }

        if ($rate !== null) {
            $lines[] = sprintf('Weekly rate: %s%% of body weight', round($rate, 2));
        }

        return array_values($lines);
    }

    /**
     * @return list<string>
     */
    private static function food(User $user, string $from): array
    {
        return array_values($user->foodEntries()->where('date', '>=', $from)->orderBy('date')->orderBy('id')->get()->toBase()
            ->groupBy(fn (FoodEntry $entry): string => $entry->date->toDateString())
            ->map(fn (Collection $entries, string $date): string => sprintf(
                '- %s, total %s: %s',
                $date,
                self::macros($entries->sum('calories'), $entries->sum('protein'), $entries->sum('carbs'), $entries->sum('fat')),
                $entries->map(fn (FoodEntry $entry): string => "{$entry->name} (".self::macros($entry->calories, $entry->protein, $entry->carbs, $entry->fat).($entry->is_estimate ? ', estimate' : '').')')->implode('; '),
            ))
            ->all());
    }

    /**
     * @return list<string>
     */
    private static function lifts(User $user, string $from): array
    {
        $exercises = Exercise::query()->availableTo($user)->get()->keyBy('id');

        return array_values($user->liftSets()->where('date', '>=', $from)->orderBy('date')->orderBy('id')->get()->toBase()
            ->groupBy(fn (LiftSet $set): string => "{$set->date->toDateString()}, {$exercises[$set->exercise_id]->name}")
            ->map(fn (Collection $sets, string $title): string => "- {$title}: ".$sets->map(fn (LiftSet $set): string => sprintf(
                '%s%s kg × %d%s',
                $exercises[$set->exercise_id]->is_bodyweight ? 'body weight + ' : '',
                $set->weight_kg,
                $set->reps,
                $set->rpe === null ? '' : " at RPE {$set->rpe}",
            ))->implode('; '))
            ->all());
    }

    /**
     * @return list<string>
     */
    private static function measurements(User $user, string $from): array
    {
        return array_values($user->measurements()->where('date', '>=', $from)->orderBy('date')->get()->toBase()
            ->map(fn (Measurement $measurement): string => "- {$measurement->date->toDateString()}: ".collect([
                'waist' => $measurement->waist_cm,
                'chest' => $measurement->chest_cm,
                'arm' => $measurement->arm_cm,
                'thigh' => $measurement->thigh_cm,
            ])->filter(fn (?float $cm): bool => $cm !== null)->map(fn (float $cm, string $part): string => "{$part} {$cm} cm")->implode(', '))
            ->all());
    }

    /**
     * @param  list<string>  $lines
     */
    private static function section(string $title, array $lines): string
    {
        return $lines === []
            ? "{$title} in the last 28 days: none."
            : "{$title} in the last 28 days:\n".implode("\n", $lines);
    }

    private static function macros(float $calories, float $protein, float $carbs, float $fat): string
    {
        return sprintf('%s kcal, %s g protein, %s g carbs, %s g fat', round($calories, 1), round($protein, 1), round($carbs, 1), round($fat, 1));
    }
}
