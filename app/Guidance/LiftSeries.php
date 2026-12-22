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
}
