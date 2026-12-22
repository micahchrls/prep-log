<?php

use App\Guidance\Macros;
use App\Guidance\TargetHistory;
use Carbon\CarbonImmutable;

it('gives the target in force on a day', function (string $date, ?int $protein) {
    $history = new TargetHistory([
        ['from' => '2026-01-10', 'until' => '2026-02-10', 'targets' => [
            ['from' => '2026-01-10', 'macros' => new Macros(100, 200, 60)],
            ['from' => '2026-01-20', 'macros' => new Macros(110, 200, 60)],
            ['from' => '2026-01-20', 'macros' => new Macros(120, 200, 60)],
        ]],
        // Started and replaced on the same day.
        ['from' => '2026-02-20', 'until' => '2026-02-20', 'targets' => [
            ['from' => '2026-02-20', 'macros' => new Macros(999, 200, 60)],
        ]],
        ['from' => '2026-02-20', 'until' => null, 'targets' => [
            ['from' => '2026-02-20', 'macros' => new Macros(130, 200, 60)],
        ]],
    ]);

    expect($history->on(CarbonImmutable::parse($date))?->protein)->toBe($protein);
})->with([
    'before any goal' => ['2026-01-09', null],
    'the first day' => ['2026-01-10', 100],
    'the day before a change' => ['2026-01-19', 100],
    'the last of two changes on one day' => ['2026-01-20', 120],
    'the last day of a goal' => ['2026-02-09', 120],
    'the day it ended' => ['2026-02-10', null],
    'between goals' => ['2026-02-15', null],
    'the day a goal replaced another' => ['2026-02-20', 130],
    'much later' => ['2026-12-01', 130],
]);
