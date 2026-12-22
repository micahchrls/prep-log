<?php

namespace App\Guidance;

use App\Enums\GoalType;

/**
 * The first target of a goal, with the figures it was worked out from.
 */
final readonly class StartingTarget
{
    private function __construct(
        public GoalType $goal,
        public BodyFigures $body,
        public Macros $macros,
        public bool $raisedToFloor,
    ) {}

    public static function for(GoalType $goal, BodyFigures $body): self
    {
        $rule = Rules::STARTING_TARGETS[$goal->value];
        $wanted = $body->maintenanceCalories() * (100 + $rule['caloriesChange']) / 100;
        $calories = max($wanted, $body->calorieFloor());

        return new self(
            $goal,
            $body,
            Macros::fit(
                calories: $calories,
                protein: $body->referenceWeightKg() * $rule['proteinPerKg'],
                fat: $calories * Rules::STARTING_FAT_SHARE / 9,
                referenceWeightKg: $body->referenceWeightKg(),
            ),
            raisedToFloor: $wanted < $body->calorieFloor(),
        );
    }

    /**
     * The figures to show and keep as an explanation.
     *
     * @return array<string, bool|float|int>
     */
    public function workings(): array
    {
        $rule = Rules::STARTING_TARGETS[$this->goal->value];

        return [
            'weightKg' => round($this->body->weightKg, 1),
            'restingCalories' => (int) round($this->body->restingCalories()),
            'activityFactor' => $this->body->activityFactor(),
            'maintenanceCalories' => (int) round($this->body->maintenanceCalories()),
            'caloriesChange' => $rule['caloriesChange'],
            'calorieFloor' => $this->body->calorieFloor(),
            'raisedToFloor' => $this->raisedToFloor,
            'proteinPerKg' => $rule['proteinPerKg'],
            'referenceWeightKg' => round($this->body->referenceWeightKg(), 1),
        ];
    }
}
