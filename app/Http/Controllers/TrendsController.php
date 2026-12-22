<?php

namespace App\Http\Controllers;

use App\Enums\TrendRange;
use App\Guidance\WeighInSeries;
use App\Models\User;
use App\Models\WeighIn;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TrendsController extends Controller
{
    /**
     * Show the Trends screen for the chosen range.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $today = $user->profile->today();
        $range = TrendRange::tryFrom($request->string('range')->toString()) ?? TrendRange::FourWeeks;

        return Inertia::render('trends', [
            'today' => $today->toDateString(),
            'range' => $range,
            'weightTrend' => ['points' => $this->weightPoints($user, $range->firstDate($today))],
        ]);
    }

    /**
     * Each weigh-in from a date on, with the 7-day average for its own date.
     *
     * @return list<array{id: int, date: string, weightKg: float, average: float}>
     */
    private function weightPoints(User $user, ?CarbonImmutable $from): array
    {
        // Averages near the start of the range need the days just before it.
        $weighIns = $user->weighIns()
            ->when($from, fn ($query) => $query->where('date', '>=', $from->subDays(6)->toDateString()))
            ->orderBy('date')
            ->get();

        $series = new WeighInSeries($weighIns->mapWithKeys(
            fn (WeighIn $weighIn): array => [$weighIn->date->toDateString() => $weighIn->weight_kg],
        )->all());

        return array_values($weighIns
            ->filter(fn (WeighIn $weighIn): bool => $from === null || $weighIn->date->gte($from))
            ->map(fn (WeighIn $weighIn): array => [
                'id' => $weighIn->id,
                'date' => $weighIn->date->toDateString(),
                'weightKg' => $weighIn->weight_kg,
                'average' => round((float) $series->sevenDayAverage($weighIn->date), 1),
            ])
            ->all());
    }
}
