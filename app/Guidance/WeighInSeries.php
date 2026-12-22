<?php

namespace App\Guidance;

use Carbon\CarbonImmutable;

/**
 * One person's weigh-ins, and the averages read from them.
 */
final readonly class WeighInSeries
{
    /**
     * @param  array<string, float>  $kgByDate  weights in kg, by Y-m-d date
     */
    public function __construct(private array $kgByDate) {}

    /**
     * The mean of the weigh-ins in the seven days ending on a date, or null when there are none.
     */
    public function sevenDayAverage(CarbonImmutable $date): ?float
    {
        $weights = $this->between($date->subDays(6), $date);

        return $weights === [] ? null : array_sum($weights) / count($weights);
    }

    /**
     * The mean of the week ending on a date, or null when it has too few weigh-ins to rely on.
     */
    public function usableWeekAverage(CarbonImmutable $lastDay): ?float
    {
        return count($this->between($lastDay->subDays(6), $lastDay)) < Rules::WEIGH_INS_PER_WEEK
            ? null
            : $this->sevenDayAverage($lastDay);
    }

    /**
     * The weigh-ins from one date to another, both included.
     *
     * @return array<string, float>
     */
    private function between(CarbonImmutable $from, CarbonImmutable $to): array
    {
        return array_filter(
            $this->kgByDate,
            fn (string $date): bool => $date >= $from->toDateString() && $date <= $to->toDateString(),
            ARRAY_FILTER_USE_KEY,
        );
    }
}
