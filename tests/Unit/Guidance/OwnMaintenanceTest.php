<?php

use App\Guidance\OwnMaintenance;
use App\Guidance\WeighInSeries;
use Carbon\CarbonImmutable;

/**
 * Logs for the 14 days from 24 February to 9 March 2026, with 10 March as today.
 *
 * @return array<string, float>
 */
function dailyLog(float $value, int $days = 14): array
{
    $log = [];

    for ($day = 0; $day < $days; $day++) {
        $log[CarbonImmutable::parse('2026-03-09')->subDays($day)->toDateString()] = $value;
    }

    return $log;
}

/** Three weigh-ins in each week. */
const TWO_WEEKS = [
    '2026-02-24' => 80.5, '2026-02-27' => 80.0, '2026-03-02' => 81.0,
    '2026-03-03' => 80.5, '2026-03-06' => 79.5, '2026-03-09' => 80.0,
];

it('corrects average calories for the change in weight', function () {
    // 0.5 kg down in a week is 550 kcal a day below maintenance.
    $own = OwnMaintenance::from(dailyLog(2500), new WeighInSeries(TWO_WEEKS), CarbonImmutable::parse('2026-03-10'), 2788);

    expect($own?->calories)->toEqualWithDelta(3050, 0.001)
        ->and($own->limited)->toBeFalse();
});

it('averages only the days with food', function () {
    $food = dailyLog(2500, 10);
    $food['2026-03-09'] = 3000;

    $own = OwnMaintenance::from($food, new WeighInSeries(TWO_WEEKS), CarbonImmutable::parse('2026-03-10'), 2788);

    expect($own?->calories)->toEqualWithDelta(3100, 0.001);
});

it('stays within 20% of the formula', function (float $eaten, float $expected) {
    $own = OwnMaintenance::from(dailyLog($eaten), new WeighInSeries(TWO_WEEKS), CarbonImmutable::parse('2026-03-10'), 2500);

    expect($own?->calories)->toEqualWithDelta($expected, 0.001)
        ->and($own->limited)->toBeTrue();
})->with([
    'too low' => [1000, 2000],
    'too high' => [4000, 3000],
]);

it('needs enough data', function (array $food, array $weighIns) {
    expect(OwnMaintenance::from($food, new WeighInSeries($weighIns), CarbonImmutable::parse('2026-03-10'), 2788))->toBeNull();
})->with([
    'calories on 9 days' => fn () => [dailyLog(2500, 9), TWO_WEEKS],
    'today does not count as the tenth day' => fn () => [[...dailyLog(2500, 9), '2026-03-10' => 2500.0], TWO_WEEKS],
    'a day before the 14 does not count either' => fn () => [[...dailyLog(2500, 9), '2026-02-23' => 2500.0], TWO_WEEKS],
    'two weigh-ins in the last week' => fn () => [dailyLog(2500), array_diff_key(TWO_WEEKS, ['2026-03-09' => 0])],
    'two weigh-ins in the week before' => fn () => [dailyLog(2500), array_diff_key(TWO_WEEKS, ['2026-02-24' => 0])],
]);
