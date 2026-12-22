<?php

namespace App\Http\Controllers;

use App\Enums\TrendRange;
use App\Guidance\IntakeReport;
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
        $chosen = $request->query('range');
        $range = (is_string($chosen) ? TrendRange::tryFrom($chosen) : null) ?? TrendRange::FourWeeks;
        $from = $range->firstDate($today);

        // The oldest week shown starts a day before the range, because weeks end yesterday, and is compared with the
        // week before it.
        $weighIns = $user->weighInSeries($from?->subDays(8));
        $intake = $user->dailyIntake($from?->subDay());
        $from ??= $this->firstLog($user, $intake) ?? $today;

        $report = new IntakeReport($intake, $weighIns, $user->targetHistory());

        return Inertia::render('trends', [
            'today' => $today->toDateString(),
            'range' => $range,
            'weightTrend' => ['points' => $this->weightPoints($user, $weighIns, $from)],
            'intake' => ['days' => $report->daysFrom($from)],
            'weeks' => $this->weeks($report, $from, $today->subDay()),
        ]);
    }

    /**
     * The first date with a weigh-in or food.
     *
     * @param  array<string, mixed>  $intake  by Y-m-d date
     */
    private function firstLog(User $user, array $intake): ?CarbonImmutable
    {
        $dates = array_filter([
            $user->weighIns()->oldest('date')->first()?->date->toDateString(),
            $intake === [] ? null : min(array_keys($intake)),
        ]);

        return $dates === [] ? null : CarbonImmutable::parse(min($dates));
    }

    /**
     * Each weigh-in from a date on, with the 7-day average for its own date.
     *
     * @return list<array{id: int, date: string, weightKg: float, average: float}>
     */
    private function weightPoints(User $user, WeighInSeries $series, CarbonImmutable $from): array
    {
        return array_values($user->weighIns()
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
     * The weeks back to a date, newest first, without those that have neither food nor a usable weight.
     *
     * @return list<array<string, mixed>>
     */
    private function weeks(IntakeReport $report, CarbonImmutable $from, CarbonImmutable $yesterday): array
    {
        $weeks = [];

        for ($lastDay = $yesterday; $lastDay->gte($from); $lastDay = $lastDay->subWeek()) {
            $week = $report->week($lastDay);

            if ($week['averageWeight'] !== null || $week['averageCalories'] !== null) {
                $weeks[] = $week;
            }
        }

        return $weeks;
    }
}
