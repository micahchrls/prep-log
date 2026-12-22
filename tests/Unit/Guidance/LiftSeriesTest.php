<?php

use App\Guidance\LiftSeries;
use App\Guidance\WeighInSeries;

it('estimates the heaviest single from one set', function (float $weightKg, int $reps, ?float $e1rm) {
    $best = LiftSeries::fromSets([['date' => '2026-03-01', 'weightKg' => $weightKg, 'reps' => $reps]])->bestByDate();

    $e1rm === null
        ? expect($best)->toBe([])
        : expect($best['2026-03-01'])->toEqualWithDelta($e1rm, 0.0001);
})->with([
    'one rep is its own weight' => [100, 1, 100],
    'two reps' => [90, 2, 96],
    'twelve reps' => [60, 12, 84],
    'thirteen reps don\'t count' => [60, 13, null],
]);

it('keeps the best of each date, oldest first', function () {
    $best = LiftSeries::fromSets([
        ['date' => '2026-03-08', 'weightKg' => 100, 'reps' => 3],
        ['date' => '2026-03-01', 'weightKg' => 90, 'reps' => 10],
        ['date' => '2026-03-01', 'weightKg' => 100, 'reps' => 1],
        ['date' => '2026-03-01', 'weightKg' => 95, 'reps' => 20],
    ])->bestByDate();

    expect(array_keys($best))->toBe(['2026-03-01', '2026-03-08'])
        ->and($best['2026-03-01'])->toEqualWithDelta(120.0, 0.0001)
        ->and($best['2026-03-08'])->toEqualWithDelta(110.0, 0.0001);
});

it('adds the latest 7-day average on or before the date to a bodyweight exercise', function (string $date, ?float $e1rm) {
    $weighIns = new WeighInSeries(['2026-03-01' => 80.0, '2026-03-03' => 82.0, '2026-03-20' => 70.0]);
    $best = LiftSeries::fromSets([['date' => $date, 'weightKg' => 9, 'reps' => 1]], $weighIns)->bestByDate();

    $e1rm === null
        ? expect($best)->toBe([])
        : expect($best[$date])->toEqualWithDelta($e1rm, 0.0001);
})->with([
    'the average of its week' => ['2026-03-03', 90.0],
    'long after the last weigh-in' => ['2026-03-15', 91.0],
    'before any weigh-in' => ['2026-02-28', null],
]);

it('scales body weight and added weight together', function () {
    $best = LiftSeries::fromSets(
        [['date' => '2026-03-01', 'weightKg' => 10, 'reps' => 6]],
        new WeighInSeries(['2026-03-01' => 80.0]),
    )->bestByDate();

    expect($best['2026-03-01'])->toEqualWithDelta(108.0, 0.0001);
});
