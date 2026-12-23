<?php

namespace App\Guidance;

use App\Enums\Formula;

/**
 * What four old formulas call the ideal weight for a height. They inform and never set a target.
 *
 * Their sources are in intent/body-insights/spec.md, "Body numbers".
 */
final readonly class IdealWeight
{
    /** The formulas start at 5 feet. */
    private const float LOWEST_HEIGHT_CM = 152.4;

    private const float CM_PER_INCH = 2.54;

    /** Kilograms at 5 feet, and for each inch above it. */
    private const array FORMULAS = [
        'male' => ['Hamwi' => [48.0, 2.7], 'Devine' => [50.0, 2.3], 'Robinson' => [52.0, 1.9], 'Miller' => [56.2, 1.41]],
        'female' => ['Hamwi' => [45.5, 2.2], 'Devine' => [45.5, 2.3], 'Robinson' => [49.0, 1.7], 'Miller' => [53.1, 1.36]],
    ];

    /**
     * @param  non-empty-array<string, float>  $kgByFormula
     */
    private function __construct(public array $kgByFormula) {}

    /**
     * Null for a height the formulas don't fit: under 5 feet, or so tall that one of them gives an underweight result.
     */
    public static function for(Formula $formula, float $heightCm): ?self
    {
        if ($heightCm < self::LOWEST_HEIGHT_CM) {
            return null;
        }

        $inches = ($heightCm - self::LOWEST_HEIGHT_CM) / self::CM_PER_INCH;
        $ideal = new self(array_map(
            fn (array $line): float => $line[0] + $line[1] * $inches,
            self::FORMULAS[$formula->value],
        ));

        return $ideal->lowest() < Rules::UNDERWEIGHT_BMI * ($heightCm / 100) ** 2 ? null : $ideal;
    }

    public function lowest(): float
    {
        return min($this->kgByFormula);
    }

    public function highest(): float
    {
        return max($this->kgByFormula);
    }
}
