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
     * @param  int|null  $averageCalories  eaten a day last week, or null without food logged
     */
    public static function from(?float $weeklyRate, ?int $averageCalories, ?int $targetCalories): ?self
    {
        return $weeklyRate === null || round($weeklyRate, 6) >= Rules::FASTEST_SAFE_RATE
            ? null
            : new self($weeklyRate, $averageCalories !== null && $averageCalories < $targetCalories);
    }
}
