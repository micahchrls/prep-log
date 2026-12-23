<?php

namespace App\Guidance;

use App\Enums\ActivityLevel;
use App\Enums\BmiCategory;
use App\Enums\Formula;
use App\Enums\GoalType;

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

    /**
     * Whether a cut would soon make this person underweight.
     */
    public function isNearUnderweight(): bool
    {
        return ! $this->isUnderweight()
            && round($this->weightKg, 6) < round($this->weightAtBmi(Rules::LOW_WEIGHT_BMI), 6);
    }

    public function bmi(): float
    {
        return $this->weightKg / ($this->heightCm / 100) ** 2;
    }

    /**
     * The BMI with one decimal. It is rounded down where rounding up would reach the next category.
     */
    public function shownBmi(): float
    {
        $rounded = round($this->bmi(), 1);

        return BmiCategory::of($rounded) === $this->bmiCategory() ? $rounded : floor($this->bmi() * 10) / 10;
    }

    public function bmiCategory(): BmiCategory
    {
        return BmiCategory::of($this->bmi());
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

    /**
     * The calories a cut may go down to, by the formula's maintenance and never by the person's logs.
     */
    public function cutLimit(): int
    {
        // Rounded first, so that a stray 0.0000001 doesn't add a calorie.
        return (int) ceil(round($this->maintenanceCalories() * (1 - Rules::LARGEST_CUT), 6));
    }

    /**
     * The lowest target Prep Log works out for a goal. One set by hand may go down to the calorie floor.
     */
    public function lowestCalories(GoalType $goal): int
    {
        return $goal === GoalType::Cut ? max($this->calorieFloor(), $this->cutLimit()) : $this->calorieFloor();
    }

    private function weightAtBmi(float $bmi): float
    {
        return $bmi * ($this->heightCm / 100) ** 2;
    }
}
