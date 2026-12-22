<?php

namespace App\Http\Controllers;

use App\Concerns\LogValidationRules;
use App\Models\FoodEntry;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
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
        $today = $user->profile->today()->toDateString();

        return Inertia::render('today', [
            'today' => $today,
            'weightToday' => $user->weighIns()->firstWhere('date', $today)?->weight_kg,
            'food' => $this->food($user, $this->chosenDate($request, $user->profile)),
            // Left out for someone tracking only, who sees no goal.
            ...$user->profile->tracking_only ? [] : [
                'goal' => $user->activeGoal?->only('type'),
            ],
        ]);
    }

    /**
     * The day whose food to show: today unless the address names another usable one.
     */
    private function chosenDate(Request $request, Profile $profile): string
    {
        $chosen = Validator::make($request->query(), ['date' => $this->logDateRules($profile)]);

        return $chosen->passes() ? $chosen->validated()['date'] : $profile->today()->toDateString();
    }

    /**
     * A day's food entries and their totals, which are missing when nothing is logged.
     *
     * @return array{date: string, totals: array<string, float>|null, entries: list<array<string, mixed>>}
     */
    private function food(User $user, string $date): array
    {
        $entries = $user->foodEntries()->where('date', $date)->orderBy('id')->get();

        return [
            'date' => $date,
            'totals' => $entries->isEmpty() ? null : [
                'calories' => round($entries->sum('calories'), 1),
                'protein' => round($entries->sum('protein'), 1),
                'carbs' => round($entries->sum('carbs'), 1),
                'fat' => round($entries->sum('fat'), 1),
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
