<?php

namespace App\Guidance;

use App\Enums\Formula;

/**
 * Roughly the most a man who trains without drugs may weigh, by Martin Berkhan's rule: height in cm minus 100 is the
 * weight in kg at about 5% body fat. It informs and never sets a target.
 *
 * Its source is in intent/body-insights/spec.md, "Body numbers".
 */
final readonly class MuscularPotential
{
    private const int RULE_BODY_FAT = 5;

    private const array BODY_FATS = [5, 10, 15];

    /** His own table ends here. */
    private const float LOWEST_HEIGHT_CM = 160;

    /** The heights he finds his rule best for. */
    private const float FITS_FROM_CM = 170;

    private const float FITS_TO_CM = 190;

    /**
     * @param  array<int, float>  $kgByBodyFat  weights with the same lean mass, by body fat in percent
     */
    private function __construct(private float $heightCm, public array $kgByBodyFat) {}

    /**
     * Null where the rule gives no good estimate: for the female formula, because it was made from men, and for a
     * height below its author's table.
     */
    public static function for(Formula $formula, float $heightCm): ?self
    {
        if ($formula !== Formula::Male || $heightCm < self::LOWEST_HEIGHT_CM) {
            return null;
        }

        $leanKg = ($heightCm - 100) * (100 - self::RULE_BODY_FAT) / 100;

        return new self($heightCm, array_combine(
            self::BODY_FATS,
            array_map(fn (int $bodyFat): float => $leanKg / (100 - $bodyFat) * 100, self::BODY_FATS),
        ));
    }

    public function fitsBest(): bool
    {
        return $this->heightCm >= self::FITS_FROM_CM && $this->heightCm <= self::FITS_TO_CM;
    }
}
