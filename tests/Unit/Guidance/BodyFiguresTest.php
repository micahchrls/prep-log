<?php

use App\Enums\ActivityLevel;
use App\Enums\Formula;
use App\Guidance\BodyFigures;

it('works out resting and maintenance calories', function (Formula $formula, ActivityLevel $activity, float $resting, float $maintenance) {
    $body = new BodyFigures($formula, $activity, heightCm: 178, age: 35, weightKg: 80);

    expect($body->restingCalories())->toEqualWithDelta($resting, 0.001)
        ->and($body->maintenanceCalories())->toEqualWithDelta($maintenance, 0.001);
})->with([
    'male, mostly sitting' => [Formula::Male, ActivityLevel::Sitting, 1742.5, 2439.5],
    'male, light' => [Formula::Male, ActivityLevel::Light, 1742.5, 2788.0],
    'female, active' => [Formula::Female, ActivityLevel::Active, 1576.5, 2837.7],
    'female, very active' => [Formula::Female, ActivityLevel::VeryActive, 1576.5, 3153.0],
]);

it('caps the reference weight at a BMI of 30', function (float $weight, float $reference) {
    $body = new BodyFigures(Formula::Male, ActivityLevel::Light, heightCm: 200, age: 35, weightKg: $weight);

    expect($body->referenceWeightKg())->toEqualWithDelta($reference, 0.001);
})->with([
    'below it' => [119.0, 119.0],
    'above it' => [150.0, 120.0],
]);

it('has a calorie floor for each formula', function () {
    $floor = fn (Formula $formula): int => (new BodyFigures($formula, ActivityLevel::Light, 178, 35, 80))->calorieFloor();

    expect($floor(Formula::Female))->toBe(1200)->and($floor(Formula::Male))->toBe(1500);
});

it('knows when someone is underweight', function (float $weight, bool $underweight) {
    // 200 cm makes a BMI of 18.5 exactly 74 kg.
    $body = new BodyFigures(Formula::Male, ActivityLevel::Light, heightCm: 200, age: 35, weightKg: $weight);

    expect($body->isUnderweight())->toBe($underweight);
})->with([[73.99, true], [74.0, false]]);
