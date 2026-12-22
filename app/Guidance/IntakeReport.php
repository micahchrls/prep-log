<?php

namespace App\Guidance;

use Carbon\CarbonImmutable;

/**
 * What a person ate against the target of each day, by day and by week.
 */
final readonly class IntakeReport
{
    /**
     * @param  array<string, array{calories: float, protein: float}>  $intake  a day's totals, by Y-m-d date
     */
    public function __construct(
        private array $intake,
        private WeighInSeries $weighIns,
        private TargetHistory $targets,
    ) {}

    /**
     * Each day with food from a date on, oldest first.
     *
     * @return list<array{date: string, calories: float, protein: float, targetCalories: int|null, targetProtein: int|null}>
     */
    public function daysFrom(CarbonImmutable $from): array
    {
        $days = array_filter($this->intake, fn (string $date): bool => $date >= $from->toDateString(), ARRAY_FILTER_USE_KEY);
        ksort($days);

        return array_map(function (string $date, array $eaten): array {
            $target = $this->targets->on(CarbonImmutable::parse($date));

            return [
                'date' => $date,
                'calories' => $eaten['calories'],
                'protein' => $eaten['protein'],
                'targetCalories' => $target?->calories(),
                'targetProtein' => $target?->protein,
            ];
        }, array_keys($days), $days);
    }

    /**
     * The week ending on a date. Figures the logs can't give are null.
     *
     * @return array{from: string, to: string, averageWeight: float|null, weeklyChange: float|null, averageCalories: int|null, averageProtein: int|null, daysOnTarget: int|null, daysWithTarget: int, daysWithFood: int}
     */
    public function week(CarbonImmutable $lastDay): array
    {
        $firstDay = $lastDay->subDays(6);
        $weight = $this->weighIns->usableWeekAverage($lastDay);
        $weightBefore = $this->weighIns->usableWeekAverage($lastDay->subWeek());
        $eaten = [];
        $daysWithTarget = 0;
        $daysOnTarget = 0;

        for ($day = $firstDay; $day->lte($lastDay); $day = $day->addDay()) {
            $intake = $this->intake[$day->toDateString()] ?? null;
            $target = $this->targets->on($day);
            $daysWithTarget += $target === null ? 0 : 1;

            if ($intake !== null) {
                $eaten[] = $intake;
                $daysOnTarget += $target?->isMetBy($intake['calories'], $intake['protein']) ? 1 : 0;
            }
        }

        return [
            'from' => $firstDay->toDateString(),
            'to' => $lastDay->toDateString(),
            'averageWeight' => $weight === null ? null : round($weight, 1),
            'weeklyChange' => $weight === null || $weightBefore === null
                ? null
                : round(($weight - $weightBefore) / $weightBefore * 100, 2),
            'averageCalories' => $eaten === [] ? null : (int) round(array_sum(array_column($eaten, 'calories')) / count($eaten)),
            'averageProtein' => $eaten === [] ? null : (int) round(array_sum(array_column($eaten, 'protein')) / count($eaten)),
            'daysOnTarget' => $daysWithTarget === 0 ? null : $daysOnTarget,
            'daysWithTarget' => $daysWithTarget,
            'daysWithFood' => count($eaten),
        ];
    }
}
