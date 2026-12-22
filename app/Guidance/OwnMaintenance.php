<?php

namespace App\Guidance;

use Carbon\CarbonImmutable;

/**
 * Maintenance calories worked out from what a person ate and how their weight changed.
 */
final readonly class OwnMaintenance
{
    private function __construct(
        public float $calories,
        public float $averageCalories,
        public float $weightChangeKg,
        /** Whether the result was kept within its distance from the formula. */
        public bool $limited,
    ) {}

    /**
     * Read the 14 days ending yesterday. Null when they hold too little data.
     *
     * @param  array<string, float>  $caloriesByDate  a day's total calories, by Y-m-d date
     */
    public static function from(array $caloriesByDate, WeighInSeries $weighIns, CarbonImmutable $today, float $formulaCalories): ?self
    {
        $from = $today->subDays(14)->toDateString();
        $logged = array_filter(
            $caloriesByDate,
            fn (string $date): bool => $date >= $from && $date < $today->toDateString(),
            ARRAY_FILTER_USE_KEY,
        );

        $lastWeek = $weighIns->usableWeekAverage($today->subDay());
        $weekBefore = $weighIns->usableWeekAverage($today->subDays(8));

        if (count($logged) < Rules::OWN_MAINTENANCE_DAYS || $lastWeek === null || $weekBefore === null) {
            return null;
        }

        $average = array_sum($logged) / count($logged);
        $change = $lastWeek - $weekBefore;
        $calories = $average - $change * Rules::KCAL_PER_KG / 7;
        $limit = $formulaCalories * Rules::OWN_MAINTENANCE_LIMIT;
        $kept = min(max($calories, $formulaCalories - $limit), $formulaCalories + $limit);

        return new self($kept, $average, $change, limited: $kept !== $calories);
    }
}
