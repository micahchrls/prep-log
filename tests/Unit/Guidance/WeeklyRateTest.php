<?php

use App\Guidance\WeighInSeries;
use Carbon\CarbonImmutable;

/**
 * Three weigh-ins of the same weight in each week, counting back from yesterday, 9 March 2026.
 *
 * @param  list<float|null>  $weeks  null for a week with only two weigh-ins
 */
function weeksOf(array $weeks): WeighInSeries
{
    $log = [];

    foreach ($weeks as $week => $kg) {
        $lastDay = CarbonImmutable::parse('2026-03-09')->subWeeks($week);

        foreach ($kg === null ? [0, 3] : [0, 3, 6] as $daysBefore) {
            $log[$lastDay->subDays($daysBefore)->toDateString()] = $kg ?? 80.0;
        }
    }

    return new WeighInSeries($log);
}

it('gives the weekly change in percent of average weight', function (array $weeks, ?float $rate) {
    $actual = weeksOf($weeks)->weeklyRate(CarbonImmutable::parse('2026-03-10'));

    $rate === null
        ? expect($actual)->toBeNull()
        : expect($actual)->toEqualWithDelta($rate, 0.0001);
})->with([
    'over two weeks when all three weeks are usable' => [[79.0, 80.5, 81.0], -1.2346],
    'over one week otherwise' => [[79.0, 80.0], -1.25],
    'over one week when the third is too thin' => [[79.0, 80.0, null], -1.25],
    'gaining' => [[80.4, 80.0], 0.5],
    'the last week is too thin' => [[null, 80.0, 81.0], null],
    'the week before is too thin' => [[79.0, null, 81.0], null],
    'nothing logged' => [[], null],
]);

it('leaves today out', function () {
    $series = new WeighInSeries([
        '2026-03-10' => 70.0, '2026-03-09' => 79.0, '2026-03-06' => 79.0, '2026-03-03' => 79.0,
        '2026-03-02' => 80.0, '2026-02-27' => 80.0, '2026-02-24' => 80.0,
    ]);

    expect($series->weeklyRate(CarbonImmutable::parse('2026-03-10')))->toEqualWithDelta(-1.25, 0.0001);
});
