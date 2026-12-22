<?php

namespace App\Guidance;

/**
 * Protein, carbs and fat in whole grams. Their calories follow from them.
 */
final readonly class Macros
{
    public function __construct(
        public int $protein,
        public int $carbs,
        public int $fat,
    ) {}

    public function calories(): int
    {
        return 4 * $this->protein + 4 * $this->carbs + 9 * $this->fat;
    }

    /**
     * Whether a day's calories and protein are on this target.
     */
    public function isMetBy(float $calories, float $protein): bool
    {
        // Rounded, so that exactly 10% off counts whatever the floats say.
        return round(abs($calories - $this->calories()), 6) <= round($this->calories() * Rules::CALORIES_TOLERANCE, 6)
            && round($protein, 6) >= round($this->protein * Rules::ENOUGH_PROTEIN, 6);
    }

    /**
     * Fit protein and fat into the calories and give carbs the rest.
     *
     * When carbs would be too low, fat gives way first and then protein, each down to its minimum. One that is
     * already below its minimum, because it was set by hand, stays. The result is never below the calories asked for.
     */
    public static function fit(float $calories, float $protein, float $fat, float $referenceWeightKg): self
    {
        $wantedFromCarbs = 4 * Rules::WANTED_CARBS;
        $lowestFat = $calories * Rules::LOWEST_FAT_SHARE / 9;
        $lowestProtein = $referenceWeightKg * Rules::LOWEST_PROTEIN_PER_KG;

        $fat = self::lower($fat, ($calories - 4 * $protein - $wantedFromCarbs) / 9, $lowestFat);
        $protein = self::lower($protein, ($calories - 9 * $fat - $wantedFromCarbs) / 4, $lowestProtein);

        $protein = (int) round($protein);
        $fat = (int) round($fat);

        // Rounded first, so that a stray 0.0000001 doesn't add a gram.
        $carbs = (int) ceil(round(($calories - 4 * $protein - 9 * $fat) / 4, 6));

        return new self($protein, max(0, $carbs), $fat);
    }

    /**
     * Lower grams to the most that leaves room for carbs, but not below the minimum.
     */
    private static function lower(float $grams, float $mostWithEnoughCarbs, float $minimum): float
    {
        return min($grams, max($mostWithEnoughCarbs, $minimum));
    }
}
