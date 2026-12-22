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
        public ?OwnMaintenance $ownMaintenance,
        public Macros $macros,
        public bool $raisedToFloor,
        /** Whether a cut was raised to its limit instead, because that is above the floor. */
        public bool $raisedToCutLimit,
    ) {}

    /**
     * Maintenance comes from the person's own logs when they hold enough data, otherwise from the formula.
     */
    public static function for(GoalType $goal, BodyFigures $body, ?OwnMaintenance $ownMaintenance = null): self
    {
        $rule = Rules::STARTING_TARGETS[$goal->value];
        $maintenance = $ownMaintenance->calories ?? $body->maintenanceCalories();
        $wanted = $maintenance * (100 + $rule['caloriesChange']) / 100;
        $lowest = $body->lowestCalories($goal);
        $calories = max($wanted, $lowest);

        return new self(
            $goal,
            $body,
            $ownMaintenance,
            Macros::fit(
                calories: $calories,
                protein: $body->referenceWeightKg() * $rule['proteinPerKg'],
                fat: $calories * Rules::STARTING_FAT_SHARE / 9,
                referenceWeightKg: $body->referenceWeightKg(),
            ),
            raisedToFloor: $wanted < $lowest && $lowest === $body->calorieFloor(),
            raisedToCutLimit: $wanted < $lowest && $lowest > $body->calorieFloor(),
        );
    }

    /**
     * The figures to show and keep as an explanation.
     *
     * @return array<string, bool|float|int|string>
     */
    public function workings(): array
    {
        $rule = Rules::STARTING_TARGETS[$this->goal->value];

        return [
            'weightKg' => round($this->body->weightKg, 1),
            'restingCalories' => (int) round($this->body->restingCalories()),
            'activityFactor' => $this->body->activityFactor(),
            'formulaCalories' => (int) round($this->body->maintenanceCalories()),
            'maintenanceFrom' => $this->ownMaintenance === null ? 'formula' : 'logs',
            'maintenanceCalories' => (int) round($this->ownMaintenance->calories ?? $this->body->maintenanceCalories()),
            ...$this->ownMaintenance === null ? [] : [
                'averageCalories' => (int) round($this->ownMaintenance->averageCalories),
                'weightChangeKg' => round($this->ownMaintenance->weightChangeKg, 2),
                'maintenanceLimited' => $this->ownMaintenance->limited,
            ],
            'caloriesChange' => $rule['caloriesChange'],
            'calorieFloor' => $this->body->calorieFloor(),
            'raisedToFloor' => $this->raisedToFloor,
            'cutLimit' => $this->body->cutLimit(),
            'raisedToCutLimit' => $this->raisedToCutLimit,
            'proteinPerKg' => $rule['proteinPerKg'],
            'referenceWeightKg' => round($this->body->referenceWeightKg(), 1),
        ];
    }
}
