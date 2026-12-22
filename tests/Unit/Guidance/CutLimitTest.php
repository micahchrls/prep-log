<?php

use App\Enums\ActivityLevel;
use App\Enums\CheckInResult;
use App\Enums\Formula;
use App\Enums\GoalType;
use App\Guidance\BodyFigures;
use App\Guidance\CheckInFigures;
use App\Guidance\CheckInOutcome;
use App\Guidance\CheckInRules;
use App\Guidance\Macros;
use App\Guidance\OwnMaintenance;
use App\Guidance\StartingTarget;
use App\Guidance\WeighInSeries;
use Carbon\CarbonImmutable;

/** Someone whose cut may go down to 1,966 kcal: 70% of 2,808. */
function cutter(): BodyFigures
{
    return new BodyFigures(Formula::Male, ActivityLevel::Light, heightCm: 180, age: 35, weightKg: 80);
}

/** Judge someone with complete logs, whose weight changes by the given percentage a week. */
function judgeAtLimit(BodyFigures $body, Macros $target, float $rate = 0.5, GoalType $goal = GoalType::Cut): CheckInOutcome
{
    return CheckInRules::judge(new CheckInFigures(
        goal: $goal,
        daysOnGoal: 20,
        weighInsLastWeek: 7,
        weighInsWeekBefore: 7,
        body: $body,
        weeklyRate: $rate,
        startingWeightKg: $body->weightKg,
        daysOnTarget: 7,
        daysWithFood: 7,
        target: $target,
    ));
}

/** Maintenance from the logs of someone at a steady weight who ate the given calories every day. */
function maintenanceFromEating(float $calories, BodyFigures $body): OwnMaintenance
{
    $today = CarbonImmutable::parse('2026-03-29');
    $days = array_map(fn (int $ago): string => $today->subDays($ago)->toDateString(), range(1, 14));

    return OwnMaintenance::from(
        array_fill_keys($days, $calories),
        new WeighInSeries(array_fill_keys($days, $body->weightKg)),
        $today,
        $body->maintenanceCalories(),
    ) ?? throw new LogicException('Too little data.');
}

it('starts a cut from own logs no lower than 70% of the formula', function () {
    // The formula gives 2,144 kcal. Logs can pull that down to 1,716, and 20% less is 1,372.
    $body = new BodyFigures(Formula::Female, ActivityLevel::Light, heightCm: 165, age: 30, weightKg: 62);

    $target = StartingTarget::for(GoalType::Cut, $body, maintenanceFromEating(1000, $body));

    expect($target->macros->calories())->toBeBetween(1502, 1505)
        ->and($target->workings())->toMatchArray(['raisedToCutLimit' => true, 'cutLimit' => 1502, 'raisedToFloor' => false]);
});

it('leaves a normal cut from the formula as it is', function () {
    $target = StartingTarget::for(GoalType::Cut, cutter());

    // 80% of 2,808.
    expect($target->macros->calories())->toBeBetween(2247, 2250)
        ->and($target->workings()['raisedToCutLimit'])->toBeFalse();
});

it('raises a starting cut to the calorie floor when that is the higher of the two', function () {
    // 70% of the formula is 1,104 kcal.
    $body = new BodyFigures(Formula::Female, ActivityLevel::Sitting, heightCm: 158, age: 70, weightKg: 65);

    $target = StartingTarget::for(GoalType::Cut, $body, maintenanceFromEating(1000, $body));

    expect($target->macros->calories())->toBeBetween(1200, 1203)
        ->and($target->workings())->toMatchArray(['raisedToFloor' => true, 'raisedToCutLimit' => false]);
});

it('stops a lower on a cut at the limit', function (BodyFigures $body, int $lowest) {
    $target = new Macros(protein: 120, carbs: (int) ceil(($lowest + 60 - 930) / 4), fat: 50);

    $outcome = judgeAtLimit($body, $target);

    // Carbs round up, so calories can end up to 3 higher.
    expect($outcome->result)->toBe(CheckInResult::Lower)
        ->and($outcome->suggestion?->calories())->toBeBetween($lowest, $lowest + 3);
})->with([
    'woman of 60 kg' => [new BodyFigures(Formula::Female, ActivityLevel::Active, 170, 28, 60), 1716],
    'man of 80 kg' => [new BodyFigures(Formula::Male, ActivityLevel::Sitting, 178, 35, 80), 1708],
    'man of 120 kg' => [new BodyFigures(Formula::Male, ActivityLevel::Sitting, 180, 30, 120), 2137],
    'woman of 70 years, at the calorie floor' => [new BodyFigures(Formula::Female, ActivityLevel::Sitting, 158, 70, 65), 1200],
]);

it('counts a cut within 25 kcal of its lowest target, or below it, as at the floor', function (BodyFigures $body, Macros $target, CheckInResult $result, string $lowest) {
    $outcome = judgeAtLimit($body, $target);

    expect($outcome->result)->toBe($result);

    if ($result === CheckInResult::AtFloor) {
        expect($outcome->suggestion)->toBeNull()
            ->and(implode(' ', $outcome->reasons))->toContain($lowest, 'slower rate', 'maintenance');
    }
})->with([
    'far below the limit' => [cutter(), new Macros(150, 90, 60), CheckInResult::AtFloor, '1,966'], // 1,500 kcal
    '25 above the limit' => [cutter(), new Macros(150, 215, 59), CheckInResult::AtFloor, '1,966'], // 1,991 kcal
    '26 above the limit' => [cutter(), new Macros(150, 213, 60), CheckInResult::Lower, ''], // 1,992 kcal
    '25 above the floor' => [new BodyFigures(Formula::Female, ActivityLevel::Sitting, 158, 70, 65), new Macros(100, 105, 45), CheckInResult::AtFloor, '1,200'],
    '26 above the floor' => [new BodyFigures(Formula::Female, ActivityLevel::Sitting, 158, 70, 65), new Macros(100, 103, 46), CheckInResult::Lower, ''],
]);

it('keeps the size of a raise from below the limit', function () {
    // 1,700 kcal. The limit is 266 higher.
    expect(judgeAtLimit(cutter(), new Macros(150, 140, 60), rate: -1.5)->suggestion?->calories())->toBeBetween(1950, 1953);
});

it('changes a cut by at most 250 either way', function (float $rate, int $calories) {
    // 2,500 kcal, far above the limit.
    expect(judgeAtLimit(cutter(), new Macros(150, 340, 60), $rate)->suggestion?->calories())->toBeBetween($calories, $calories + 3);
})->with(['lower' => [0.5, 2250], 'raise' => [-2.5, 2750]]);

it('lets other goals go down to the calorie floor', function (GoalType $goal) {
    // 1,525 and 1,526 kcal.
    $atFloor = judgeAtLimit(cutter(), new Macros(150, 130, 45), rate: 1.0, goal: $goal);
    $above = judgeAtLimit(cutter(), new Macros(150, 128, 46), rate: 1.0, goal: $goal);

    expect($atFloor->result)->toBe(CheckInResult::AtFloor)
        ->and(implode(' ', $atFloor->reasons))->toContain('1,500')
        ->and($above->suggestion?->calories())->toBeBetween(1500, 1504);
})->with([GoalType::Bulk, GoalType::Strength]);
