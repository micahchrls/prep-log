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
     * The latest 7-day average on or before a date, however long ago, or null without an earlier weigh-in.
     */
    public function latestAverage(CarbonImmutable $date): ?float
    {
        $earlier = array_filter(
            $this->kgByDate,
            fn (string $day): bool => $day <= $date->toDateString(),
            ARRAY_FILTER_USE_KEY,
        );

        // Once a week has passed since the last weigh-in, the last average there was is that weigh-in alone.
        return $earlier === [] ? null : $this->sevenDayAverage($date) ?? $earlier[max(array_keys($earlier))];
    }

    /**
     * How many weigh-ins the week ending on a date has.
     */
    public function weekCount(CarbonImmutable $lastDay): int
    {
        return count($this->between($lastDay->subDays(6), $lastDay));
    }

    /**
     * The mean of the week ending on a date, or null when it has too few weigh-ins to rely on.
     */
    public function usableWeekAverage(CarbonImmutable $lastDay): ?float
    {
        return $this->weekCount($lastDay) < Rules::WEIGH_INS_PER_WEEK
            ? null
            : $this->sevenDayAverage($lastDay);
    }

    /**
     * How fast weight is changing, in percent of average weight a week. Negative means losing.
     *
     * It compares weeks ending yesterday: over two weeks when three are usable, otherwise over one. Null when the last
     * two aren't both usable.
     */
    public function weeklyRate(CarbonImmutable $today): ?float
    {
        [$last, $second, $third] = array_map(
            fn (int $week): ?float => $this->usableWeekAverage($today->subDay()->subWeeks($week)),
            [0, 1, 2],
        );

        return match (true) {
            $last === null || $second === null => null,
            $third === null => ($last - $second) / $second * 100,
            default => ($last - $third) / $third / 2 * 100,
        };
    }

    /**
     * How much the average of the week ending yesterday differs from the week before's, in percent. Null when either
     * isn't usable.
     */
    public function lastWeekChange(CarbonImmutable $today): ?float
    {
        $last = $this->usableWeekAverage($today->subDay());
        $before = $this->usableWeekAverage($today->subDay()->subWeek());

        return $last === null || $before === null ? null : ($last - $before) / $before * 100;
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
