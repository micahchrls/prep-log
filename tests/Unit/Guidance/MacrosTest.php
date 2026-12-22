<?php

use App\Guidance\Macros;

it('adds up the calories of its grams', function () {
    expect((new Macros(protein: 160, carbs: 259, fat: 62))->calories())->toBe(2234);
});

it('fits protein, carbs and fat into the calories', function (array $given, array $expected) {
    [$calories, $protein, $fat, $referenceWeight] = $given;

    $macros = Macros::fit($calories, $protein, $fat, $referenceWeight);

    expect([$macros->protein, $macros->carbs, $macros->fat])->toBe($expected)
        ->and($macros->calories())->toBeGreaterThanOrEqual((int) ceil($calories));
})->with([
    'carbs take what is left, rounded up' => [[2230.4, 160.0, 61.96, 80.0], [160, 259, 62]],
    'carbs above 100 g leave fat alone' => [[1300.0, 130.0, 42.0, 60.0], [130, 101, 42]],
    'fat gives way until carbs reach 100 g' => [[1200.0, 130.0, 33.33, 65.0], [130, 101, 31]],
    'then protein gives way, with fat at 20%' => [[1200.0, 150.0, 33.33, 75.0], [140, 100, 27]],
    'protein stops at 1.6 g per kg' => [[1200.0, 200.0, 33.33, 120.0], [192, 48, 27]],
    'fat already below 20% stays as it is' => [[1200.0, 160.0, 20.0, 75.0], [155, 100, 20]],
    'protein already below 1.6 g per kg stays as it is' => [[1200.0, 170.0, 20.0, 120.0], [170, 85, 20]],
    'carbs never go below zero' => [[1200.0, 300.0, 40.0, 187.5], [300, 0, 27]],
]);
