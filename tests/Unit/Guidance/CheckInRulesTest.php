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

/**
 * Judge someone 180 cm tall at 80 kg on 2,000 kcal, whose logs are complete, apart from what a test changes.
 *
 * @param  list<string>  $fallingLifts
 */
function judge(
    GoalType $goal,
    float $rate = 0.0,
    float $weightKg = 80.0,
    float $startingWeightKg = 80.0,
    int $daysOnGoal = 20,
    int $daysOnTarget = 7,
    ?Macros $target = null,
    array $fallingLifts = [],
    ?bool $liftsImproved = null,
    int $weighInsLastWeek = 7,
    int $weighInsWeekBefore = 7,
): CheckInOutcome {
    return CheckInRules::judge(new CheckInFigures(
        goal: $goal,
        daysOnGoal: $daysOnGoal,
        weighInsLastWeek: $weighInsLastWeek,
        weighInsWeekBefore: $weighInsWeekBefore,
        body: new BodyFigures(Formula::Male, ActivityLevel::Light, 180, 35, $weightKg),
        weeklyRate: $rate,
        startingWeightKg: $startingWeightKg,
        daysOnTarget: $daysOnTarget,
        daysWithFood: 7,
        target: $target ?? new Macros(protein: 150, carbs: 215, fat: 60),
        fallingLifts: $fallingLifts,
        liftsImproved: $liftsImproved,
    ));
}

it('judges the weekly rate by goal', function (GoalType $goal, float $rate, CheckInResult $result) {
    expect(judge($goal, rate: $rate)->result)->toBe($result);
})->with([
    'cut, too fast' => [GoalType::Cut, -1.01, CheckInResult::Raise],
    'cut, fastest' => [GoalType::Cut, -1.0, CheckInResult::Keep],
    'cut, slowest' => [GoalType::Cut, -0.5, CheckInResult::Keep],
    'cut, too slow' => [GoalType::Cut, -0.49, CheckInResult::Lower],
    'cut, gaining' => [GoalType::Cut, 0.4, CheckInResult::Lower],
    'bulk, too slow' => [GoalType::Bulk, 0.24, CheckInResult::Raise],
    'bulk, slowest' => [GoalType::Bulk, 0.25, CheckInResult::Keep],
    'bulk, fastest' => [GoalType::Bulk, 0.5, CheckInResult::Keep],
    'bulk, too fast' => [GoalType::Bulk, 0.51, CheckInResult::Lower],
    'strength, losing' => [GoalType::Strength, -0.26, CheckInResult::Raise],
    'strength, lowest' => [GoalType::Strength, -0.25, CheckInResult::Keep],
    'strength, highest' => [GoalType::Strength, 0.25, CheckInResult::Keep],
    'strength, gaining too fast' => [GoalType::Strength, 0.26, CheckInResult::Lower],
]);

it('ignores errors too small to be real at a threshold', function () {
    expect(judge(GoalType::Cut, rate: -1.0000000001)->result)->toBe(CheckInResult::Keep)
        ->and(judge(GoalType::Cut, rate: -0.4999999999)->result)->toBe(CheckInResult::Keep);
});

it('judges recomp and maintenance by distance from the starting weight', function (GoalType $goal, float $weightKg, float $rate, CheckInResult $result) {
    // 2% of 80 kg is 1.6 kg.
    expect(judge($goal, rate: $rate, weightKg: $weightKg)->result)->toBe($result);
})->with([GoalType::Recomp, GoalType::Maintenance])->with([
    'over 2% below and losing' => [78.3, -0.1, CheckInResult::Raise],
    'over 2% below and steady' => [78.3, 0.0, CheckInResult::Raise],
    'over 2% below but coming back' => [78.3, 0.1, CheckInResult::Keep],
    '2% below' => [78.4, -0.1, CheckInResult::Keep],
    '2% above' => [81.6, 0.1, CheckInResult::Keep],
    'over 2% above and gaining' => [81.7, 0.1, CheckInResult::Lower],
    'over 2% above and steady' => [81.7, 0.0, CheckInResult::Lower],
    'over 2% above but coming back' => [81.7, -0.1, CheckInResult::Keep],
]);

it('raises a cut by 100 when two key lifts fall and weight is on track', function () {
    $outcome = judge(GoalType::Cut, rate: -0.75, fallingLifts: ['Squat', 'Deadlift']);

    expect($outcome->result)->toBe(CheckInResult::Raise)
        ->and($outcome->suggestion?->calories())->toBe(2100)
        ->and(implode(' ', $outcome->reasons))->toContain('Squat', 'Deadlift')
        ->and(judge(GoalType::Cut, rate: -0.75, fallingLifts: ['Squat'])->result)->toBe(CheckInResult::Keep);
});

it('raises a strength goal by 100 when lifts are flat after 28 days', function (int $days, ?bool $improved, CheckInResult $result) {
    $outcome = judge(GoalType::Strength, rate: 0.1, daysOnGoal: $days, liftsImproved: $improved);

    expect($outcome->result)->toBe($result)
        ->and($outcome->suggestion?->calories())->toBe($result === CheckInResult::Raise ? 2100 : null);
})->with([
    'flat' => [28, false, CheckInResult::Raise],
    'flat, but too soon to say' => [27, false, CheckInResult::Keep],
    'improved' => [28, true, CheckInResult::Keep],
    'no lifts to compare' => [28, null, CheckInResult::Keep],
]);

it('lets weight decide before lifts', function () {
    expect(judge(GoalType::Cut, rate: -0.2, fallingLifts: ['Squat', 'Deadlift'])->result)->toBe(CheckInResult::Lower)
        ->and(judge(GoalType::Strength, rate: 0.4, daysOnGoal: 40, liftsImproved: false)->result)->toBe(CheckInResult::Lower);
});

it('ignores lifts on goals that aren\'t judged by them', function (GoalType $goal, float $rate) {
    expect(judge($goal, rate: $rate, daysOnGoal: 20, fallingLifts: ['Squat', 'Deadlift'], liftsImproved: false)->result)
        ->toBe(CheckInResult::Keep);
})->with([[GoalType::Bulk, 0.4], [GoalType::Maintenance, 0.0]]);

it('sizes a change to the gap', function (GoalType $goal, float $rate, float $weightKg, Macros $suggestion) {
    // Protein and fat stay at 150 g and 60 g. Carbs round up, so calories can end a little higher.
    expect(judge($goal, rate: $rate, weightKg: $weightKg)->suggestion)->toEqual($suggestion);
})->with([
    '154 rounds to 150 more' => [GoalType::Bulk, 0.2, 80, new Macros(150, 253, 60)],
    '154 rounds to 150 fewer' => [GoalType::Strength, 0.3, 80, new Macros(150, 178, 60)],
    '119 rounds to 125 fewer' => [GoalType::Strength, 0.26, 80, new Macros(150, 184, 60)],
    '177 rounds to 175 more on a cut' => [GoalType::Cut, -1.01, 62, new Macros(150, 259, 60)],
    '177 rounds to 175 fewer on a cut' => [GoalType::Cut, -0.49, 62, new Macros(150, 172, 60)],
    'at least 100' => [GoalType::Bulk, 0.24, 50, new Macros(150, 240, 60)],
    'at most 250, but not below the cut limit of 1,966' => [GoalType::Cut, 0.5, 80, new Macros(150, 207, 60)],
]);

it('changes recomp and maintenance by 100', function (GoalType $goal) {
    expect(judge($goal, weightKg: 76)->suggestion?->calories())->toBe(2100)
        ->and(judge($goal, weightKg: 84)->suggestion?->calories())->toBe(1900);
})->with([GoalType::Recomp, GoalType::Maintenance]);

it('lowers fat to keep 100 g of carbs, as the macro rules say', function () {
    $suggestion = judge(GoalType::Strength, rate: 0.3, target: new Macros(protein: 180, carbs: 100, fat: 60))->suggestion;

    expect($suggestion)->toEqual(new Macros(protein: 180, carbs: 101, fat: 43));
});

it('never suggests less than the calorie floor', function (int $carbs, int $fat, CheckInResult $result) {
    $outcome = judge(GoalType::Cut, rate: 0.5, target: new Macros(protein: 150, carbs: $carbs, fat: $fat));

    expect($outcome->result)->toBe($result);

    $result === CheckInResult::AtFloor
        ? expect($outcome->suggestion)->toBeNull()
        : expect($outcome->suggestion->calories())->toBeBetween(1966, 1970);
})->with([
    'on the floor' => [120, 47, CheckInResult::AtFloor], // 1,503 kcal
    '25 above it' => [130, 45, CheckInResult::AtFloor], // 1,525 kcal
    '26 above the cut limit of 1,966' => [213, 60, CheckInResult::Lower], // 1,992 kcal
]);

it('never suggests fewer calories below a BMI of 18.5', function (GoalType $goal, float $rate, float $startingWeightKg) {
    // At 180 cm that is 59.94 kg.
    $below = judge($goal, rate: $rate, weightKg: 59.9, startingWeightKg: $startingWeightKg);
    $atFloor = judge($goal, rate: $rate, weightKg: 59.9, startingWeightKg: $startingWeightKg, target: new Macros(120, 142, 50));
    $above = judge($goal, rate: $rate, weightKg: 60, startingWeightKg: $startingWeightKg);

    expect($below->result)->toBe(CheckInResult::Keep)
        ->and($below->suggestion)->toBeNull()
        ->and($atFloor->result)->toBe(CheckInResult::Keep)
        ->and($above->result)->toBe(CheckInResult::Lower);
})->with([
    'bulk' => [GoalType::Bulk, 0.8, 58],
    'strength' => [GoalType::Strength, 0.8, 58],
    'maintenance' => [GoalType::Maintenance, 0.8, 58],
    'recomp' => [GoalType::Recomp, 0.8, 58],
]);

it('says what is missing before judging anything', function (CheckInOutcome $outcome, CheckInResult $result, string $missing) {
    expect($outcome->result)->toBe($result)
        ->and($outcome->suggestion)->toBeNull()
        ->and($outcome->result->isJudged())->toBeFalse()
        ->and(implode(' ', $outcome->reasons))->toContain($missing);
})->with([
    'too early, whatever else is missing' => [
        fn () => judge(GoalType::Cut, daysOnGoal: 13, weighInsLastWeek: 0, daysOnTarget: 0), CheckInResult::TooEarly, '14 days',
    ],
    'too few weigh-ins last week' => [
        fn () => judge(GoalType::Cut, weighInsLastWeek: 2, daysOnTarget: 0), CheckInResult::NeedsData, '2 weigh-ins',
    ],
    'too few weigh-ins the week before' => [
        fn () => judge(GoalType::Cut, weighInsWeekBefore: 1), CheckInResult::NeedsData, '1 weigh-in',
    ],
    'on target too rarely' => [
        fn () => judge(GoalType::Cut, daysOnTarget: 5), CheckInResult::OffTarget, '5 of the last 7 days',
    ],
]);

it('judges from day 14, with 3 weigh-ins a week and 6 days on target', function () {
    $outcome = judge(GoalType::Cut, rate: -0.75, daysOnGoal: 14, daysOnTarget: 6, weighInsLastWeek: 3, weighInsWeekBefore: 3);

    expect($outcome->result)->toBe(CheckInResult::Keep)
        ->and($outcome->result->isJudged())->toBeTrue()
        ->and($outcome->reasons)->not->toBeEmpty();
});
