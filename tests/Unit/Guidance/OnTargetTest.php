<?php

use App\Guidance\Macros;

it('counts a day within 10% of calories with at least 90% of protein', function (float $calories, float $protein, bool $met) {
    // 2,000 kcal
    $target = new Macros(protein: 150, carbs: 215, fat: 60);

    expect($target->isMetBy($calories, $protein))->toBe($met);
})->with([
    'spot on' => [2000, 150, true],
    '10% under' => [1800, 150, true],
    '10% over' => [2200, 150, true],
    'more than 10% under' => [1799.9, 150, false],
    'more than 10% over' => [2200.1, 150, false],
    '90% of protein' => [2000, 135, true],
    'less protein' => [2000, 134.9, false],
    'far more protein' => [2000, 300, true],
]);
