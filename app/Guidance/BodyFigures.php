<?php

namespace App\Guidance;

use App\Enums\ActivityLevel;
use App\Enums\Formula;

/**
 * The body details that targets are worked out from.
 */
final readonly class BodyFigures
{
    public function __construct(
        public Formula $formula,
        public ActivityLevel $activityLevel,
        public float $heightCm,
        public int $age,
        public float $weightKg,
    ) {}

    public function isUnderweight(): bool
    {
        return round($this->weightKg, 6) < round($this->weightAtBmi(Rules::UNDERWEIGHT_BMI), 6);
    }

    public function bmi(): float
    {
        return $this->weightKg / ($this->heightCm / 100) ** 2;
    }

    /**
     * The weight protein is worked out from.
     */
    public function referenceWeightKg(): float
    {
        return min($this->weightKg, $this->weightAtBmi(Rules::REFERENCE_BMI));
    }

    /**
     * Calories burned at rest a day, by the Mifflin-St Jeor formula.
     */
    public function restingCalories(): float
    {
        $constant = match ($this->formula) {
            Formula::Male => 5,
            Formula::Female => -161,
        };

        return 10 * $this->weightKg + 6.25 * $this->heightCm - 5 * $this->age + $constant;
    }

    public function activityFactor(): float
    {
        return Rules::ACTIVITY_FACTORS[$this->activityLevel->value];
    }

    public function maintenanceCalories(): float
    {
        return $this->restingCalories() * $this->activityFactor();
    }

    public function calorieFloor(): int
    {
        return $this->formula->calorieFloor();
    }

    private function weightAtBmi(float $bmi): float
    {
        return $bmi * ($this->heightCm / 100) ** 2;
    }
}
