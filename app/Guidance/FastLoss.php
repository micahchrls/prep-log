<?php

namespace App\Guidance;

/**
 * A warning about losing weight too fast. It holds for every goal and doesn't depend on a check-in.
 */
final readonly class FastLoss
{
    private function __construct(
        public float $weeklyRate,
        public bool $isBelowTarget,
    ) {}

    /**
     * @param  float|null  $weeklyRate  from the week before to last week, in percent
     * @param  float  $eatenCalories  on last week's days with both food and a target
     * @param  float  $targetCalories  of the same days together
     */
    public static function from(?float $weeklyRate, float $eatenCalories, float $targetCalories): ?self
    {
        return $weeklyRate === null || round($weeklyRate, 6) >= Rules::FASTEST_SAFE_RATE
            ? null
            : new self($weeklyRate, round($eatenCalories, 1) < $targetCalories);
    }
}
