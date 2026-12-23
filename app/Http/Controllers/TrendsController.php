<?php

namespace App\Http\Controllers;

use App\Enums\TrendRange;
use App\Guidance\IntakeReport;
use App\Guidance\TrendSentences;
use App\Models\User;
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

        $points = $user->weightPoints($weighIns, $from);
        $lastWeek = $report->week($today->subDay());

        return Inertia::render('trends', [
            'today' => $today->toDateString(),
            'range' => $range,
            'weightTrend' => ['summary' => TrendSentences::weight($points), 'points' => $points],
            'intake' => [
                'caloriesSummary' => TrendSentences::intake($lastWeek['averageCalories'], 'kcal', $lastWeek['daysWithFood']),
                'proteinSummary' => TrendSentences::intake($lastWeek['averageProtein'], 'g', $lastWeek['daysWithFood']),
                'days' => $report->daysFrom($from),
            ],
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
