<?php

namespace App\Http\Controllers;

use App\Concerns\LogValidationRules;
use App\Enums\CoachAccess;
use App\Models\FoodEntry;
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
        $weighIns = $user->weighInSeries($today->subDays(21));

        return Inertia::render('today', [
            'today' => $today->toDateString(),
            'weightToday' => $user->weighIns()->firstWhere('date', $today->toDateString())?->weight_kg,
            'weight' => [
                'average' => $this->rounded($weighIns->sevenDayAverage($today), 1),
                'weeklyRate' => $this->rounded($weighIns->weeklyRate($today), 2),
            ],
            'coachAccess' => CoachAccess::for($user),
            'food' => $this->food($user, $this->chosenLogDate($request, $user->profile)),
            // Left out for someone tracking only, who sees no goal and none of its warnings.
            ...$user->profile->tracking_only ? [] : [
                'goal' => $user->activeGoal?->only('type'),
                'stopCut' => $user->shouldStopCut(),
                'fastLoss' => $user->fastLossWarning(),
            ],
        ]);
    }

    private function rounded(?float $figure, int $decimals): ?float
    {
        return $figure === null ? null : round($figure, $decimals);
    }

    /**
     * A day's food entries, their totals and the target the day had. The totals are missing when nothing is logged.
     *
     * @return array{date: string, totals: array<string, float>|null, target: array<string, int>|null, entries: list<array<string, mixed>>}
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
