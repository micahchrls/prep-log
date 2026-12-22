<?php

use App\Enums\ActivityLevel;
use App\Enums\CheckInResult;
use App\Enums\Formula;
use App\Enums\GoalType;
use App\Guidance\BodyFigures;
use App\Guidance\CheckInFigures;
use App\Guidance\CheckInOutcome;
use App\Guidance\CheckInRules;
use App\Guidance\FastLoss;
use App\Guidance\Macros;

/**
 * Judge someone 180 cm tall with complete logs and a steady weight, apart from what a test changes.
 */
function advise(
    GoalType $goal,
    float $weightKg = 80.0,
    ?float $rate = 0.0,
    int $daysOnGoal = 30,
    int $weighInsLastWeek = 7,
    ?bool $liftsImproved = null,
    ?float $waistChangeCm = null,
    ?Macros $target = null,
): CheckInOutcome {
    return CheckInRules::judge(new CheckInFigures(
        goal: $goal,
        daysOnGoal: $daysOnGoal,
        weighInsLastWeek: $weighInsLastWeek,
        weighInsWeekBefore: $rate === null ? 0 : 7,
        body: $weighInsLastWeek < 3 ? null : new BodyFigures(Formula::Male, ActivityLevel::Light, 180, 35, $weightKg),
        weeklyRate: $weighInsLastWeek < 3 ? null : $rate,
        startingWeightKg: $weightKg,
        daysOnTarget: 7,
        daysWithFood: 7,
        target: $target ?? new Macros(protein: 150, carbs: 215, fat: 60),
        liftsImproved: $liftsImproved,
        waistChangeCm: $waistChangeCm,
    ));
}

it('suggests leaving a cut below a BMI of 18.5, before anything else', function (int $daysOnGoal, ?float $rate) {
    // At 180 cm that is 59.94 kg.
    $outcome = advise(GoalType::Cut, weightKg: 59.9, daysOnGoal: $daysOnGoal, rate: $rate);

    expect($outcome->result)->toBe(CheckInResult::SwitchGoal)
        ->and($outcome->result->isJudged())->toBeTrue()
        ->and($outcome->suggestion)->toBeNull()
        ->and(implode(' ', $outcome->reasons))->toContain('maintenance');
})->with([
    'in the first 14 days, with one week of weigh-ins' => [7, null],
    'losing too fast' => [30, -1.5],
    'not losing' => [30, 0.0],
]);

it('doesn\'t suggest leaving a cut otherwise', function (GoalType $goal, float $weightKg, int $weighIns) {
    expect(advise($goal, weightKg: $weightKg, weighInsLastWeek: $weighIns)->result)->not->toBe(CheckInResult::SwitchGoal);
})->with([
    'just above the limit' => [GoalType::Cut, 60.0, 7],
    'too few weigh-ins to know' => [GoalType::Cut, 59.0, 2],
    'another goal' => [GoalType::Bulk, 59.0, 7],
]);

it('offers a way forward at the calorie floor on a cut', function () {
    $outcome = advise(GoalType::Cut, target: new Macros(protein: 150, carbs: 120, fat: 47));

    expect($outcome->result)->toBe(CheckInResult::AtFloor)
        ->and($outcome->suggestion)->toBeNull()
        ->and(implode(' ', $outcome->reasons))->toContain('slower', 'maintenance');
});

it('says when a recomp isn\'t progressing', function (int $days, ?bool $lifts, ?float $waist, CheckInResult $result) {
    $outcome = advise(GoalType::Recomp, daysOnGoal: $days, liftsImproved: $lifts, waistChangeCm: $waist);

    expect($outcome->result)->toBe($result)
        ->and($outcome->suggestion)->toBeNull();
})->with([
    'neither improved' => [28, false, 0.0, CheckInResult::ReviewTraining],
    'too soon to say' => [27, false, 0.0, CheckInResult::Keep],
    'lifts improved' => [28, true, 0.0, CheckInResult::Keep],
    'waist down 1 cm' => [28, false, -1.0, CheckInResult::Keep],
    'waist down less' => [28, false, -0.9, CheckInResult::ReviewTraining],
    'lifts improved, no waist' => [28, true, null, CheckInResult::Keep],
    'waist down, no lifts' => [28, null, -1.0, CheckInResult::Keep],
    'nothing to compare' => [28, null, null, CheckInResult::ReviewTraining],
]);

it('says what to log when a recomp\'s progress can\'t be compared', function (?bool $lifts, ?float $waist, array $says, array $leavesOut) {
    $reasons = implode(' ', advise(GoalType::Recomp, liftsImproved: $lifts, waistChangeCm: $waist)->reasons);

    expect($reasons)->toContain(...$says);
    foreach ($leavesOut as $text) {
        expect($reasons)->not->toContain($text);
    }
})->with([
    'neither' => [null, null, ['Log your key lifts', 'Log your waist'], ['another goal']],
    'no waist' => [false, null, ['Log your waist', 'another goal'], ['Log your key lifts']],
    'no lifts' => [null, 0.0, ['Log your key lifts', 'another goal'], ['Log your waist']],
    'both compared' => [false, 0.0, ['another goal'], ['Log your']],
]);

it('expects progress only from a recomp, and only with weight on track', function (float $weightKg, float $rate, CheckInResult $result) {
    $drifted = CheckInRules::judge(new CheckInFigures(
        goal: GoalType::Recomp,
        daysOnGoal: 30,
        weighInsLastWeek: 7,
        weighInsWeekBefore: 7,
        body: new BodyFigures(Formula::Male, ActivityLevel::Light, 180, 35, $weightKg),
        weeklyRate: $rate,
        startingWeightKg: 80,
        daysOnTarget: 7,
        daysWithFood: 7,
        target: new Macros(protein: 150, carbs: 215, fat: 60),
        liftsImproved: false,
        waistChangeCm: 0.0,
    ));

    expect($drifted->result)->toBe($result)
        ->and(advise(GoalType::Maintenance, liftsImproved: false, waistChangeCm: 0.0)->result)->toBe(CheckInResult::Keep);
})->with([
    'drifting away' => [76.0, -0.3, CheckInResult::Raise],
    'too light but coming back' => [76.0, 0.3, CheckInResult::Keep],
    'too heavy but coming back' => [84.0, -0.3, CheckInResult::Keep],
    'at the edge of the range' => [81.6, 0.3, CheckInResult::ReviewTraining],
]);

it('warns about losing over 1% a week', function (?float $rate, bool $warns) {
    expect(FastLoss::from($rate, eatenCalories: 0, targetCalories: 0) !== null)->toBe($warns);
})->with([
    'over 1%' => [-1.01, true],
    'exactly 1%' => [-1.0, false],
    '1% apart from float noise' => [-1.0000000001, false],
    'gaining' => [1.5, false],
    'unknown' => [null, false],
]);

it('says to eat up to the target only when below it', function (float $eaten, float $target, bool $below) {
    expect(FastLoss::from(-1.5, $eaten, $target)?->isBelowTarget)->toBe($below);
})->with([
    'below' => [1999, 2000, true],
    'on it' => [2000, 2000, false],
    'no day with both food and a target' => [0, 0, false],
]);
