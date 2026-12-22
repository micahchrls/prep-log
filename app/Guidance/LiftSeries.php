<?php

namespace App\Guidance;

use Carbon\CarbonImmutable;

/**
 * One person's strength at one exercise: the best e1RM of each date.
 */
final readonly class LiftSeries
{
    /**
     * @param  array<string, float>  $bestByDate  e1RM in kg, by Y-m-d date
     */
    private function __construct(private array $bestByDate) {}

    /**
     * Sets that say nothing about e1RM are left out: too many repetitions, or no body weight known yet.
     *
     * @param  list<array{date: string, weightKg: float, reps: int}>  $sets
     * @param  WeighInSeries|null  $bodyweight  for an exercise that lifts the body too
     */
    public static function fromSets(array $sets, ?WeighInSeries $bodyweight = null): self
    {
        $best = [];

        foreach ($sets as $set) {
            $bodyKg = $bodyweight === null ? 0.0 : $bodyweight->latestAverage(CarbonImmutable::parse($set['date']));

            if ($bodyKg === null || $set['reps'] < 1 || $set['reps'] > Rules::E1RM_MAX_REPS) {
                continue;
            }

            $loadKg = $bodyKg + $set['weightKg'];
            $e1rm = $set['reps'] === 1 ? $loadKg : $loadKg * (1 + $set['reps'] / 30);
            $best[$set['date']] = max($e1rm, $best[$set['date']] ?? 0.0);
        }

        ksort($best);

        return new self($best);
    }

    /**
     * @return array<string, float> e1RM in kg by Y-m-d date, oldest first
     */
    public function bestByDate(): array
    {
        return $this->bestByDate;
    }

    /**
     * Only the dates from one on.
     */
    public function since(CarbonImmutable $date): self
    {
        return new self(array_filter(
            $this->bestByDate,
            fn (string $day): bool => $day >= $date->toDateString(),
            ARRAY_FILTER_USE_KEY,
        ));
    }

    /**
     * The best of each of the last four weeks ending yesterday, latest first. Null for a week without counting sets.
     *
     * @return array{float|null, float|null, float|null, float|null}
     */
    public function weeklyBests(CarbonImmutable $today): array
    {
        return [
            $this->weekBest($today->subDays(1)),
            $this->weekBest($today->subDays(8)),
            $this->weekBest($today->subDays(15)),
            $this->weekBest($today->subDays(22)),
        ];
    }

    /**
     * Whether the weekly best dropped by more than 1% two weeks in a row.
     */
    public function isFalling(CarbonImmutable $today): bool
    {
        [$last, $second, $third] = $this->weeklyBests($today);

        return $last !== null && $second !== null && $third !== null
            && self::isBelow($last, $second)
            && self::isBelow($second, $third);
    }

    /**
     * Whether the best of the last two weeks is more than 1% above the best of the two before. Null when either has none.
     */
    public function hasImproved(CarbonImmutable $today): ?bool
    {
        [$last, $second, $third, $fourth] = $this->weeklyBests($today);
        $recent = max($last ?? 0.0, $second ?? 0.0);
        $earlier = max($third ?? 0.0, $fourth ?? 0.0);

        return $recent === 0.0 || $earlier === 0.0
            ? null
            : round($recent, 6) > round($earlier * (1 + Rules::LIFT_CHANGE), 6);
    }

    private static function isBelow(float $best, float $before): bool
    {
        return round($best, 6) < round($before * (1 - Rules::LIFT_CHANGE), 6);
    }

    private function weekBest(CarbonImmutable $lastDay): ?float
    {
        $bests = array_filter(
            $this->bestByDate,
            fn (string $day): bool => $day >= $lastDay->subDays(6)->toDateString() && $day <= $lastDay->toDateString(),
            ARRAY_FILTER_USE_KEY,
        );

        return $bests === [] ? null : max($bests);
    }
}
