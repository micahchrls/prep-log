<?php

use App\Models\CheckIn;
use App\Models\User;
use App\Models\WeighIn;
use Inertia\Testing\AssertableInertia;
use Tests\Support\LoggedPerson;

beforeEach(fn () => $this->travelTo('2026-03-29 12:00:00'));

/**
 * The warning both screens send, after checking that it is the same one.
 *
 * @return array{weeklyRate: float, isBelowTarget: bool, suggestsRaise: bool}|null
 */
$warningOnBothScreens = function (User $user): ?array {
    $warnings = array_map(
        function (string $screen) use ($user): ?array {
            $props = test()->actingAs($user)->get(route($screen))->assertOk()->inertiaProps();
            expect($props)->toHaveKey('fastLoss');

            return $props['fastLoss'];
        },
        ['dashboard', 'check-in'],
    );

    expect($warnings[0])->toBe($warnings[1]);

    return $warnings[0];
};

it('warns on Today and Check-in about losing over 1% in the last week', function () use ($warningOnBothScreens) {
    $user = LoggedPerson::byWeek([78.8, 80]);
    LoggedPerson::startGoal($user);

    expect($warningOnBothScreens($user))->toBe(['weeklyRate' => -1.5, 'isBelowTarget' => false, 'suggestsRaise' => false]);
});

it('warns on neither screen without a fast loss to show', function (array $kgByWeek, int $weighIns) use ($warningOnBothScreens) {
    $user = LoggedPerson::byWeek($kgByWeek, $weighIns);
    LoggedPerson::startGoal($user);

    expect($warningOnBothScreens($user))->toBeNull();
})->with([
    'exactly 1%' => [[79.2, 80], 7],
    'too few weigh-ins' => [[78, 80], 2],
    'one week only' => [[78], 7],
    'gaining' => [[81, 80], 7],
]);

it('warns on Today during the wait after a check-in', function () {
    $user = LoggedPerson::byWeek([78, 80]);
    CheckIn::factory()->for(LoggedPerson::startGoal($user))->create(['date' => '2026-03-28']);
    $this->actingAs($user);

    $this->get(route('check-in'))->assertInertia(fn (AssertableInertia $page) => $page->where('canRun', false));
    $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page->where('fastLoss.weeklyRate', -2.5));
});

it('gives the same advice on both screens', function (array $kgByWeek, ?int $eaten, bool $eatUp, bool $raise) use ($warningOnBothScreens) {
    $user = LoggedPerson::byWeek($kgByWeek, eaten: $eaten);
    LoggedPerson::startGoal($user);

    expect($warningOnBothScreens($user))->toMatchArray(['isBelowTarget' => $eatUp, 'suggestsRaise' => $raise]);
})->with([
    'below target after two fast weeks' => [[78, 79, 80], 1500, true, false],
    'on target after two fast weeks' => [[78, 79, 80], 2000, false, true],
    'on target after one fast week' => [[79, 80, 80], 2000, false, false],
    'no food logged after two fast weeks' => [[78, 79, 80], null, false, true],
]);

it('warns someone without a goal, who has no target to raise', function () use ($warningOnBothScreens) {
    expect($warningOnBothScreens(LoggedPerson::byWeek([78, 79, 80])))
        ->toBe(['weeklyRate' => -1.27, 'isBelowTarget' => false, 'suggestsRaise' => false]);
});

it('shows both warnings to someone who is also underweight on a cut', function () {
    // 59 kg at 180 cm is a BMI of 18.2.
    $user = LoggedPerson::byWeek([59, 60]);
    LoggedPerson::startGoal($user);

    $this->actingAs($user)->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('stopCut', true)
        ->where('fastLoss.weeklyRate', -1.67));
});

it('leaves the warning out for someone tracking only', function () {
    $user = LoggedPerson::byWeek([78, 79, 80], profile: ['tracking_only' => true]);

    $this->actingAs($user)->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
        ->missing('fastLoss')->missing('stopCut')->missing('goal'));
});

it('warns about now while Today shows a past day', function () {
    $user = LoggedPerson::byWeek([78, 80]);

    $this->actingAs($user)->get(route('dashboard', ['date' => '2026-03-01']))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('food.date', '2026-03-01')
        ->where('fastLoss.weeklyRate', -2.5));
});

it('compares the weeks of the person\'s own days near midnight UTC', function (string $timezone, string $now) use ($warningOnBothScreens) {
    $this->travelTo($now);
    $user = LoggedPerson::byWeek([78, 80], profile: ['timezone' => $timezone]);
    $today = $user->profile->today();
    // Today and the day before both weeks don't count. In UTC, one of them would.
    WeighIn::factory()->for($user)->create(['date' => $today, 'weight_kg' => 120]);
    WeighIn::factory()->for($user)->create(['date' => $today->subDays(15), 'weight_kg' => 40]);

    expect($warningOnBothScreens($user)['weeklyRate'])->toBe(-2.5);
})->with([
    'already tomorrow' => ['Pacific/Auckland', '2026-03-28 23:30:00'],
    'still yesterday' => ['America/Los_Angeles', '2026-03-29 00:30:00'],
]);
