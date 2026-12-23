<?php

use App\Enums\ActivityLevel;
use App\Enums\BmiCategory;
use App\Enums\Formula;
use App\Guidance\BodyFigures;
use App\Guidance\ExampleMacros;
use App\Guidance\IdealWeight;
use App\Guidance\MuscularPotential;

function bodyOf(float $heightCm, float $weightKg, Formula $formula = Formula::Male): BodyFigures
{
    return new BodyFigures($formula, ActivityLevel::Light, $heightCm, 35, $weightKg);
}

it('works out the four ideal weights', function (Formula $formula, float $heightCm, array $expected) {
    $ideal = IdealWeight::for($formula, $heightCm);

    expect(array_map(fn (float $kg): float => round($kg, 1), $ideal->kgByFormula))->toBe($expected)
        ->and($ideal->lowest())->toEqualWithDelta(min($expected), 0.05)
        ->and($ideal->highest())->toEqualWithDelta(max($expected), 0.05);
})->with([
    'male, 180 cm' => [Formula::Male, 180, ['Hamwi' => 77.3, 'Devine' => 75.0, 'Robinson' => 72.6, 'Miller' => 71.5]],
    'female, 165 cm' => [Formula::Female, 165, ['Hamwi' => 56.4, 'Devine' => 56.9, 'Robinson' => 57.4, 'Miller' => 59.8]],
]);

it('has no ideal weight where the formulas don\'t fit', function (Formula $formula, float $heightCm, bool $fits) {
    expect(IdealWeight::for($formula, $heightCm) !== null)->toBe($fits);
})->with([
    'just under 5 feet' => [Formula::Female, 152.3, false],
    '5 feet' => [Formula::Female, 152.4, true],
    // Miller gives 89.3 kg, a BMI of 18.4.
    'so tall that a result is underweight' => [Formula::Female, 220, false],
    'tall' => [Formula::Male, 210, true],
]);

it('puts a BMI in its category', function (float $weightKg, BmiCategory $category) {
    // At 200 cm, the BMI is a quarter of the weight.
    expect(bodyOf(200, $weightKg)->bmiCategory())->toBe($category);
})->with([
    [73.9, BmiCategory::Underweight],
    [74.0, BmiCategory::Healthy],
    [99.9, BmiCategory::Healthy],
    [100.0, BmiCategory::Overweight],
    [119.9, BmiCategory::Overweight],
    [120.0, BmiCategory::Obesity],
]);

it('works out the BMI of both examples', function () {
    expect(round(bodyOf(180, 80)->bmi(), 1))->toBe(24.7)
        ->and(round(bodyOf(165, 62, Formula::Female)->bmi(), 1))->toBe(22.8);
});

it('keeps the same lean mass at each body fat', function () {
    $potential = MuscularPotential::for(Formula::Male, 180);

    expect(array_map(fn (float $kg): float => round($kg, 1), $potential->kgByBodyFat))->toBe([5 => 80.0, 10 => 84.4, 15 => 89.4]);

    foreach ($potential->kgByBodyFat as $bodyFat => $kg) {
        expect($kg * (100 - $bodyFat) / 100)->toEqualWithDelta(76, 0.0001);
    }
});

it('has no muscular potential where the rule wasn\'t made for it', function (Formula $formula, float $heightCm, bool $has, bool $fitsBest) {
    $potential = MuscularPotential::for($formula, $heightCm);

    expect($potential !== null)->toBe($has)->and($potential?->fitsBest() ?? false)->toBe($fitsBest);
})->with([
    'female formula' => [Formula::Female, 175, false, false],
    'under 160 cm' => [Formula::Male, 159.9, false, false],
    '160 cm' => [Formula::Male, 160, true, false],
    '170 cm' => [Formula::Male, 170, true, true],
    '190 cm' => [Formula::Male, 190, true, true],
    'over 190 cm' => [Formula::Male, 190.1, true, false],
]);

it('splits calories into protein, fat and carbs', function () {
    $splits = ExampleMacros::for(2400);

    // 30/35/35, 40/40/20 and 30/20/50 percent of 2,400 kcal.
    expect($splits['moderate']->protein)->toBe(180)
        ->and($splits['moderate']->fat)->toBe(93)
        ->and($splits['moderate']->carbs)->toBe(211)
        ->and($splits['lower']->protein)->toBe(240)
        ->and($splits['lower']->fat)->toBe(107)
        ->and($splits['lower']->carbs)->toBe(120)
        ->and($splits['higher']->protein)->toBe(180)
        ->and($splits['higher']->fat)->toBe(53)
        ->and($splits['higher']->carbs)->toBe(301)
        ->and(array_keys($splits))->toBe(['moderate', 'lower', 'higher']);
});

it('never falls below the calories, whatever the rounding', function () {
    foreach (range(1200, 4000, 7) as $calories) {
        foreach (ExampleMacros::for($calories) as $macros) {
            expect($macros->calories())->toBeGreaterThanOrEqual($calories)->toBeLessThan($calories + 4);
        }
    }
});
