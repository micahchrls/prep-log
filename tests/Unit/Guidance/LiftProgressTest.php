<?php

use App\Guidance\LiftSeries;
use Carbon\CarbonImmutable;

/**
 * One single a week, counting back from yesterday, 28 March 2026.
 *
 * @param  list<float|null>  $kgByWeek  latest week first
 */
function weeklySingles(array $kgByWeek): LiftSeries
{
    $sets = [];

    foreach ($kgByWeek as $week => $kg) {
        if ($kg !== null) {
            $date = CarbonImmutable::parse('2026-03-28')->subWeeks($week)->toDateString();
            $sets[] = ['date' => $date, 'weightKg' => $kg, 'reps' => 1];
        }
    }

    return LiftSeries::fromSets($sets);
}

it('falls when each week\'s best is over 1% below the week before', function (array $weeks, bool $falling) {
    expect(weeklySingles($weeks)->isFalling(CarbonImmutable::parse('2026-03-29')))->toBe($falling);
})->with([
    'two drops over 1%' => [[98, 99.1, 100.2], true],
    'last drop exactly 1%' => [[99, 100, 102], false],
    'first drop exactly 1%' => [[97, 99, 100], false],
    'only the last week dropped' => [[95, 100, 100], false],
    'a week without sets' => [[95, null, 100], false],
    'two weeks only' => [[95, 100], false],
]);

it('improves when the last two weeks beat the two before by over 1%', function (array $weeks, ?bool $improved) {
    expect(weeklySingles($weeks)->hasImproved(CarbonImmutable::parse('2026-03-29')))->toBe($improved);
})->with([
    'over 1% better' => [[90, 101.1, 100, 95], true],
    'exactly 1% better' => [[101, 90, 100, 95], false],
    'worse' => [[90, 90, 100, 100], false],
    'one week in each half is enough' => [[null, 102, null, 100], true],
    'nothing recent' => [[null, null, 100, 100], null],
    'nothing to compare with' => [[100, 100, null, null], null],
]);

it('leaves out today and earlier goals', function () {
    $series = LiftSeries::fromSets([
        ['date' => '2026-03-29', 'weightKg' => 200, 'reps' => 1],
        ['date' => '2026-03-28', 'weightKg' => 100, 'reps' => 1],
        ['date' => '2026-03-14', 'weightKg' => 90, 'reps' => 1],
        ['date' => '2026-03-02', 'weightKg' => 100, 'reps' => 1],
    ]);
    $today = CarbonImmutable::parse('2026-03-29');

    expect($series->hasImproved($today))->toBeFalse()
        ->and($series->since(CarbonImmutable::parse('2026-03-10'))->hasImproved($today))->toBeTrue();
});
