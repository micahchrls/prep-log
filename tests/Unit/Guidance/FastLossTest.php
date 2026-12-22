<?php

use App\Guidance\FastLoss;

it('suggests a raise only after two weeks in a row of losing over 1%', function (?float $lastWeek, ?float $weekBefore, ?bool $suggests) {
    expect(FastLoss::from($lastWeek, 14000, 14000, $weekBefore)?->suggestsRaise)->toBe($suggests);
})->with([
    'both over 1%' => [-1.01, -1.01, true],
    'exactly 1% the week before' => [-1.5, -1.0, false],
    '1% the week before, apart from float noise' => [-1.5, -1.0000000001, false],
    'only last week' => [-1.5, 0.0, false],
    'week before unknown' => [-1.5, null, false],
    // No warning at all, so nothing to suggest.
    'only the week before' => [-1.0, -1.5, null],
]);

it('suggests a raise only to someone who eats their target', function (float $eaten, bool $suggests) {
    expect(FastLoss::from(-1.5, $eaten, 14000, -1.5)?->suggestsRaise)->toBe($suggests);
})->with(['on target' => [14000, true], 'above it' => [15000, true], 'below it' => [13999, false]]);
