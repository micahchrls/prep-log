<?php

namespace App\Actions;

use App\Guidance\CheckInFigures;
use App\Guidance\CheckInOutcome;
use App\Guidance\CheckInRules;
use App\Guidance\IntakeReport;
use App\Guidance\LiftSeries;
use App\Models\Exercise;
use App\Models\Goal;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RunCheckIn
{
    /**
     * Judge the person's current goal from their logs up to yesterday, and save the result if it could be judged.
     *
     * @throws ValidationException while the wait after the last judged check-in lasts
     */
    public function handle(User $user): CheckInOutcome
    {
        return DB::transaction(function () use ($user): CheckInOutcome {
            $user->lockForChange();
            abort_if($user->profile->tracking_only, 403);

            $goal = $user->activeGoal()->firstOrFail();
            $today = $user->profile->today();

            $waitEndsOn = $goal->checkInWaitEndsOn();

            if ($waitEndsOn !== null && $today->lt($waitEndsOn)) {
                throw ValidationException::withMessages([
                    'check_in' => __('It\'s too soon for another check-in.'),
                ]);
            }

            $lifts = $this->keyLifts($user, $goal);
            $figures = $this->figures($user, $goal, $today, $lifts);
            $outcome = CheckInRules::judge($figures);

            if ($outcome->result->isJudged()) {
                $goal->expireSuggestion();
                $goal->checkIns()->create([
                    'date' => $today,
                    'result' => $outcome->result,
                    'figures' => $this->snapshot($user, $goal, $today, $figures, $lifts),
                    'reasons' => $outcome->reasons,
                    'calories' => $outcome->suggestion?->calories(),
                    'protein' => $outcome->suggestion?->protein,
                    'carbs' => $outcome->suggestion?->carbs,
                    'fat' => $outcome->suggestion?->fat,
                ]);
            }

            return $outcome;
        });
    }

    /**
     * @param  array<string, LiftSeries>  $lifts
     */
    private function figures(User $user, Goal $goal, CarbonImmutable $today, array $lifts): CheckInFigures
    {
        $yesterday = $today->subDay();
        $weighIns = $user->weighInSeries($goal->started_on);
        $averageKg = $weighIns->usableWeekAverage($yesterday);
        $lastWeek = (new IntakeReport($user->dailyIntake($today->subDays(7)), $weighIns, $user->targetHistory()))
            ->week($yesterday);

        $improvements = array_filter(
            array_map(fn (LiftSeries $lift): ?bool => $lift->hasImproved($today), $lifts),
            fn (?bool $improved): bool => $improved !== null,
        );

        return new CheckInFigures(
            goal: $goal->type,
            daysOnGoal: (int) $goal->started_on->diffInDays($today),
            weighInsLastWeek: $weighIns->weekCount($yesterday),
            weighInsWeekBefore: $weighIns->weekCount($yesterday->subWeek()),
            body: $averageKg === null ? null : $user->profile->bodyFigures($averageKg),
            weeklyRate: $weighIns->weeklyRate($today),
            startingWeightKg: $goal->starting_weight_kg,
            daysOnTarget: $lastWeek['daysOnTarget'] ?? 0,
            daysWithFood: $lastWeek['daysWithFood'],
            target: $goal->currentTarget()->firstOrFail()->macros(),
            fallingLifts: array_keys(array_filter($lifts, fn (LiftSeries $lift): bool => $lift->isFalling($today))),
            liftsImproved: $improvements === [] ? null : in_array(true, $improvements, true),
            waistChangeCm: $this->waistChange($user, $goal, $today),
        );
    }

    /**
     * How the latest waist of the last two weeks differs from the latest of the two before, on this goal.
     */
    private function waistChange(User $user, Goal $goal, CarbonImmutable $today): ?float
    {
        $latest = fn (CarbonImmutable $from, CarbonImmutable $to): ?float => $user->measurements()
            ->whereNotNull('waist_cm')
            ->whereBetween('date', [$from->max($goal->started_on)->toDateString(), $to->toDateString()])
            ->latest('date')
            ->first()
            ?->waist_cm;

        $recent = $latest($today->subDays(14), $today->subDay());
        $earlier = $latest($today->subDays(28), $today->subDays(15));

        return $recent === null || $earlier === null ? null : $recent - $earlier;
    }

    /**
     * The person's key lifts since the goal started.
     *
     * @return array<string, LiftSeries> by exercise name
     */
    private function keyLifts(User $user, Goal $goal): array
    {
        return $user->keyLifts()->orderBy('name')->get()
            ->mapWithKeys(fn (Exercise $exercise): array => [
                $exercise->name => $user->liftSeries($exercise)->since($goal->started_on),
            ])
            ->all();
    }

    /**
     * The figures to keep with the result, rounded for reading.
     *
     * @param  array<string, LiftSeries>  $lifts
     * @return array<string, mixed>
     */
    private function snapshot(User $user, Goal $goal, CarbonImmutable $today, CheckInFigures $figures, array $lifts): array
    {
        $weighIns = $user->weighInSeries($goal->started_on);
        $average = function (int $weeksBack) use ($weighIns, $today): ?float {
            $kg = $weighIns->usableWeekAverage($today->subDay()->subWeeks($weeksBack));

            return $kg === null ? null : round($kg, 2);
        };

        return [
            'daysOnGoal' => $figures->daysOnGoal,
            'startingWeightKg' => round($figures->startingWeightKg, 2),
            'lastWeekKg' => $average(0),
            'weekBeforeKg' => $average(1),
            'thirdWeekKg' => $average(2),
            'weeklyRate' => $figures->weeklyRate === null ? null : round($figures->weeklyRate, 2),
            'bmi' => $figures->body === null ? null : round($figures->body->bmi(), 1),
            'waistChangeCm' => $figures->waistChangeCm === null ? null : round($figures->waistChangeCm, 1),
            'daysOnTarget' => $figures->daysOnTarget,
            'target' => [
                'calories' => $figures->target->calories(),
                'protein' => $figures->target->protein,
                'carbs' => $figures->target->carbs,
                'fat' => $figures->target->fat,
            ],
            'lifts' => array_map(
                fn (string $name, LiftSeries $lift): array => [
                    'name' => $name,
                    // Best e1RM in kg of each week, latest first.
                    'weeklyBests' => array_map(
                        fn (?float $kg): ?float => $kg === null ? null : round($kg, 1),
                        $lift->weeklyBests($today),
                    ),
                ],
                array_keys($lifts),
                $lifts,
            ),
        ];
    }
}
