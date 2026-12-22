<?php

use App\Guidance\WeighInSeries;
use Carbon\CarbonImmutable;

it('averages the seven days ending on the date', function () {
    $series = new WeighInSeries([
        '2026-03-03' => 90.0, // eighth day back, outside the window
        '2026-03-04' => 80.0,
        '2026-03-07' => 81.0,
        '2026-03-10' => 82.6,
        '2026-03-11' => 95.0, // after the date
    ]);

    expect($series->sevenDayAverage(CarbonImmutable::parse('2026-03-10')))->toEqualWithDelta(81.2, 0.0001);
});

it('has no average when the seven days hold no weigh-in', function () {
    $series = new WeighInSeries(['2026-03-03' => 90.0]);

    expect($series->sevenDayAverage(CarbonImmutable::parse('2026-03-10')))->toBeNull();
});
