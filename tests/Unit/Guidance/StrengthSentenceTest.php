<?php

use App\Guidance\TrendSentences;

it('says how an exercise changed over the last weeks', function (array $bestByDate, ?string $sentence) {
    $points = array_map(
        fn (string $date, float $e1rm): array => ['date' => $date, 'e1rm' => $e1rm],
        array_keys($bestByDate),
        $bestByDate,
    );

    expect(TrendSentences::strength('Bench Press', $points))->toBe($sentence);
})->with([
    'holding' => [['2026-11-18' => 82.1, '2026-12-02' => 80.0, '2026-12-16' => 82.1], 'Bench Press is holding at 82.1 kg'],
    'up 1% still holds' => [['2026-11-18' => 100.0, '2026-12-16' => 101.0], 'Bench Press is holding at 101.0 kg'],
    'up' => [['2026-11-18' => 100.0, '2026-12-16' => 101.1], 'Bench Press is up 1.1 kg in four weeks, to 101.1 kg'],
    'down' => [['2026-11-18' => 100.0, '2026-12-16' => 98.9], 'Bench Press is down 1.1 kg in four weeks, to 98.9 kg'],
    'only the last four weeks count' => [['2026-06-01' => 60.0, '2026-12-02' => 80.0, '2026-12-16' => 90.0], 'Bench Press is up 10.0 kg in two weeks, to 90.0 kg'],
    'a long break' => [['2026-09-23' => 90.0, '2026-12-16' => 80.0], 'Bench Press is down 10.0 kg in 12 weeks, to 80.0 kg'],
    'days apart' => [['2026-12-13' => 80.0, '2026-12-16' => 82.0], 'Bench Press is up 2.0 kg in three days, to 82.0 kg'],
    'a day apart' => [['2026-12-15' => 80.0, '2026-12-16' => 82.0], 'Bench Press is up 2.0 kg in one day, to 82.0 kg'],
    'one date' => [['2026-12-16' => 82.1], 'Bench Press starts at 82.1 kg'],
    'almost no weight' => [['2026-12-13' => 0.0, '2026-12-16' => 0.0], 'Bench Press is holding at 0.0 kg'],
    'nothing to chart' => [[], null],
]);
