<?php

namespace App\Http\Controllers;

use App\Concerns\LogValidationRules;
use App\Enums\CheckInResult;
use App\Enums\CoachAccess;
use App\Enums\TrendRange;
use App\Guidance\WeightPace;
use App\Models\FoodEntry;
use App\Models\Goal;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TodayController extends Controller
{
    use LogValidationRules;

    /**
     * Show the Today screen.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $today = $user->profile->today();
        $goal = $user->profile->tracking_only ? null : $user->activeGoal;
        $stopCut = $user->shouldStopCut();
        $chartFrom = TrendRange::FourWeeks->firstDate($today) ?? $today;
        // The first day of the chart has an average over the six days before it as well.
        $weighIns = $user->weighInSeries($chartFrom->subDays(6));
        $weeklyRate = $weighIns->weeklyRate($today);

        return Inertia::render('today', [
            'today' => $today->toDateString(),
            'weightToday' => $user->weighIns()->firstWhere('date', $today->toDateString())?->weight_kg,
            'weight' => [
                'average' => $this->rounded($weighIns->sevenDayAverage($today), 1),
                'weeklyRate' => $this->rounded($weeklyRate, 2),
                // The aim of a cut would argue against the advice to stop it.
                'pace' => WeightPace::describe($weeklyRate, $stopCut ? null : $goal?->type, $goal?->starting_weight_kg),
                'points' => $user->weightPoints($weighIns, $chartFrom),
            ],
            'coachAccess' => CoachAccess::for($user),
            'food' => $this->food($user, $this->chosenLogDate($request, $user->profile)),
            // Left out for someone tracking only, who sees no goal and none of its warnings.
            ...$user->profile->tracking_only ? [] : [
                'goal' => $goal?->only('type'),
                'checkIn' => $goal === null ? null : $this->checkIn($user, $goal, $today),
                'stopCut' => $stopCut,
                'fastLoss' => $user->fastLossWarning(),
            ],
        ]);
    }

    /**
     * What the check-in needs next: a decision, a run, or only time.
     *
     * @return array{state: string, nextOn: string, latest: array<string, mixed>|null}
     */
    private function checkIn(User $user, Goal $goal, CarbonImmutable $today): array
    {
        $latest = $goal->latestCheckIn;
        $nextOn = $goal->nextCheckInOn();
        // Accepting is refused then, so Today mustn't put the lower target forward.
        $isUnsafe = $latest?->result === CheckInResult::Lower && $user->bodyFigures()?->isUnderweight();

        return [
            'state' => match (true) {
                $latest?->suggestion() !== null && $latest->decision === null => 'suggestion',
                $today->gte($nextOn) => 'ready',
                default => 'waiting',
            },
            'nextOn' => $nextOn->toDateString(),
            'latest' => $latest === null ? null : [
                'date' => $latest->date->toDateString(),
                'result' => $latest->result,
                'calories' => $isUnsafe ? null : $latest->suggestion()?->calories(),
            ],
        ];
    }

    /**
     * How far a day's calories are from its target, such as "865 kcal left" or "120 kcal over".
     */
    private function balance(float $eaten, int $target): string
    {
        $left = round($target - $eaten, 1);
        $figure = number_format(abs($left), fmod($left, 1) === 0.0 ? 0 : 1);

        return $left < 0 ? "{$figure} kcal over" : "{$figure} kcal left";
    }

    private function rounded(?float $figure, int $decimals): ?float
    {
        return $figure === null ? null : round($figure, $decimals);
    }

    /**
     * A day's food entries, their totals and the target the day had. The totals are missing when nothing is logged.
     *
     * @return array{date: string, totals: array<string, float>|null, target: array<string, int>|null, balance: string|null, entries: list<array<string, mixed>>}
     */
    private function food(User $user, string $date): array
    {
        $target = $user->targetHistory()->on(CarbonImmutable::parse($date));
        $entries = $user->foodEntries()->where('date', $date)->orderBy('id')->get();

        return [
            'date' => $date,
            'totals' => $entries->isEmpty() ? null : [
                'calories' => round($entries->sum('calories'), 1),
                'protein' => round($entries->sum('protein'), 1),
                'carbs' => round($entries->sum('carbs'), 1),
                'fat' => round($entries->sum('fat'), 1),
            ],
            'target' => $target === null ? null : [
                'calories' => $target->calories(),
                'protein' => $target->protein,
                'carbs' => $target->carbs,
                'fat' => $target->fat,
            ],
            'balance' => $target === null ? null : $this->balance((float) $entries->sum('calories'), $target->calories()),
            'entries' => array_values($entries->map(fn (FoodEntry $entry): array => [
                'id' => $entry->id,
                'date' => $entry->date->toDateString(),
                'name' => $entry->name,
                'calories' => $entry->calories,
                'protein' => $entry->protein,
                'carbs' => $entry->carbs,
                'fat' => $entry->fat,
                'isEstimate' => $entry->is_estimate,
            ])->all()),
        ];
    }
}
