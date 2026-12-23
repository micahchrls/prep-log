<?php

use App\Guidance\TrendSentences;

/** Averages on some dates, as the weight chart has them. */
$points = fn (array $averages): array => array_map(
    fn (string $date, float $average): array => ['date' => $date, 'average' => $average],
    array_keys($averages),
    $averages,
);

it('says how the 7-day average changed over the time the weigh-ins cover', function (array $averages, string $sentence) use ($points) {
    expect(TrendSentences::weight($points($averages)))->toBe($sentence);
})->with([
    'falling' => [['2026-11-26' => 87.8, '2026-12-10' => 88.4, '2026-12-21' => 87.2], 'Down 0.6 kg in four weeks'],
    'rising' => [['2026-11-26' => 71.0, '2026-12-24' => 72.3], 'Up 1.3 kg in four weeks'],
    'steady' => [['2026-11-26' => 66.0, '2026-12-10' => 67.0, '2026-12-24' => 66.0], 'Steady at 66.0 kg over four weeks'],
    'a whole kilogram' => [['2026-10-01' => 80.0, '2026-12-24' => 79.0], 'Down 1.0 kg in 12 weeks'],
    'a year' => [['2025-12-24' => 90.0, '2026-12-24' => 80.5], 'Down 9.5 kg in 52 weeks'],
    'one week' => [['2026-12-17' => 80.0, '2026-12-24' => 79.9], 'Down 0.1 kg in one week'],
    'less than the range has room for' => [['2026-12-10' => 80.0, '2026-12-24' => 79.0], 'Down 1.0 kg in two weeks'],
    'under a week' => [['2026-12-18' => 80.0, '2026-12-24' => 79.0], 'Keep weighing in for a week to see a change'],
    'one weigh-in' => [['2026-12-24' => 79.0], 'Keep weighing in for a week to see a change'],
]);

it('says what a day of last week had on average', function (?int $average, int $days, string $sentence) {
    expect(TrendSentences::intake($average, 'kcal', $days))->toBe($sentence);
})->with([
    'every day logged' => [2353, 7, '2,353 kcal a day last week'],
    'some days logged' => [2353, 5, '2,353 kcal a day last week, on 5 days logged'],
    'one day logged' => [900, 1, '900 kcal a day last week, on 1 day logged'],
    'nothing logged' => [null, 0, 'No food logged last week'],
]);
