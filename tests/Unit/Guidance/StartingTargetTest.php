<?php

use App\Enums\ActivityLevel;
use App\Enums\Formula;
use App\Enums\GoalType;
use App\Guidance\BodyFigures;
use App\Guidance\StartingTarget;

it('gives each goal its own target', function (GoalType $goal, array $expected) {
    // Maintenance is 2,788 kcal.
    $body = new BodyFigures(Formula::Male, ActivityLevel::Light, heightCm: 178, age: 35, weightKg: 80);

    $macros = StartingTarget::for($goal, $body)->macros;

    expect([$macros->calories(), $macros->protein, $macros->carbs, $macros->fat])->toBe($expected);
})->with([
    'cut' => [GoalType::Cut, [2234, 160, 259, 62]],
    'bulk' => [GoalType::Bulk, [3069, 128, 448, 85]],
    'recomp' => [GoalType::Recomp, [2789, 160, 364, 77]],
    'maintenance' => [GoalType::Maintenance, [2789, 128, 396, 77]],
    'strength' => [GoalType::Strength, [2929, 128, 422, 81]],
]);

it('works protein out from the weight at a BMI of 30 for a heavier body', function (GoalType $goal, int $protein) {
    // At 178 cm that is 95.05 kg.
    $body = new BodyFigures(Formula::Male, ActivityLevel::Light, heightCm: 178, age: 35, weightKg: 120);

    expect(StartingTarget::for($goal, $body)->macros->protein)->toBe($protein);
})->with([[GoalType::Cut, 190], [GoalType::Maintenance, 152]]);

it('raises a target below the calorie floor to it', function () {
    $body = new BodyFigures(Formula::Female, ActivityLevel::Sitting, heightCm: 150, age: 60, weightKg: 45);

    $target = StartingTarget::for(GoalType::Cut, $body);

    expect($target->raisedToFloor)->toBeTrue()
        ->and($target->macros->calories())->toBe(1201);
});

it('never goes below the calorie floor, whatever the body', function (Formula $formula) {
    foreach (GoalType::cases() as $goal) {
        foreach ([100, 150, 200, 250] as $height) {
            foreach ([18, 60, 110] as $age) {
                foreach ([30, 45, 80, 150, 300] as $weight) {
                    $body = new BodyFigures($formula, ActivityLevel::Sitting, $height, $age, $weight);
                    $macros = StartingTarget::for($goal, $body)->macros;

                    expect($macros->calories())->toBeGreaterThanOrEqual($body->calorieFloor())
                        ->and(min($macros->protein, $macros->carbs, $macros->fat))->toBeGreaterThanOrEqual(0);
                }
            }
        }
    }
})->with(Formula::cases());
