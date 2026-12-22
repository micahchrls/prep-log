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
        /** After two such weeks in a row, unless eating up to the target comes first. */
        public bool $suggestsRaise,
    ) {}

    /**
     * @param  float|null  $weeklyRate  from the week before to last week, in percent
     * @param  float  $eatenCalories  on last week's days with both food and a target
     * @param  float  $targetCalories  of the same days together
     * @param  float|null  $weekBeforeRate  the same change a week earlier, or null when it isn't known
     */
    public static function from(?float $weeklyRate, float $eatenCalories, float $targetCalories, ?float $weekBeforeRate = null): ?self
    {
        if ($weeklyRate === null || ! self::isTooFast($weeklyRate)) {
            return null;
        }

        $isBelowTarget = round($eatenCalories, 1) < $targetCalories;

        return new self(
            $weeklyRate,
            $isBelowTarget,
            suggestsRaise: ! $isBelowTarget && $weekBeforeRate !== null && self::isTooFast($weekBeforeRate),
        );
    }

    private static function isTooFast(float $rate): bool
    {
        return round($rate, 6) < Rules::FASTEST_SAFE_RATE;
    }
}
