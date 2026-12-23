<?php

use App\Enums\CheckInResult;
use App\Enums\SuggestionDecision;
use App\Models\CheckIn;
use App\Models\FoodEntry;
use App\Models\Profile;
use App\Models\User;
use App\Models\WeighIn;
use Inertia\Testing\AssertableInertia;
use Tests\Support\LoggedPerson;

beforeEach(fn () => $this->travelTo('2026-03-10 12:00:00'));

/** Check what Today sends to a person. */
$assertToday = fn (User $user, Closure $check, array $query = []) => test()->actingAs($user)
    ->get(route('dashboard', $query))
    ->assertOk()
    ->assertInertia($check);

it('shows when the next check-in can be judged', function () use ($assertToday) {
    $user = LoggedPerson::byWeek([80]);
    LoggedPerson::startGoal($user, daysAgo: 5);

    $assertToday($user, fn (AssertableInertia $page) => $page
        ->where('checkIn.state', 'waiting')
        ->where('checkIn.nextOn', '2026-03-19')
        ->where('checkIn.latest', null));
});

it('says a check-in is ready from the day it can be judged', function (int $daysAgo, string $state) use ($assertToday) {
    $user = LoggedPerson::byWeek([80]);
    LoggedPerson::startGoal($user, daysAgo: $daysAgo);

    $assertToday($user, fn (AssertableInertia $page) => $page->where('checkIn.state', $state));
})->with(['the day before' => [13, 'waiting'], 'the day itself' => [14, 'ready'], 'later' => [40, 'ready']]);

it('puts a suggestion that waits for a decision first', function () use ($assertToday) {
    $user = LoggedPerson::byWeek([80]);
    $goal = LoggedPerson::startGoal($user, daysAgo: 60);
    CheckIn::factory()->for($goal)->suggesting()->create(['date' => '2026-02-01']);

    $assertToday($user, fn (AssertableInertia $page) => $page
        ->where('checkIn.state', 'suggestion')
        ->where('checkIn.latest.calories', 1752));
});

it('shows the last result while the next check-in waits', function (SuggestionDecision $decision) use ($assertToday) {
    $user = LoggedPerson::byWeek([80]);
    $goal = LoggedPerson::startGoal($user, daysAgo: 60);
    CheckIn::factory()->for($goal)->suggesting()->create(['date' => '2026-03-08', 'decision' => $decision, 'decided_at' => now()]);

    $assertToday($user, fn (AssertableInertia $page) => $page
        ->where('checkIn.state', 'waiting')
        ->where('checkIn.nextOn', '2026-03-22')
        ->where('checkIn.latest.date', '2026-03-08')
        ->where('checkIn.latest.result', 'lower'));
})->with([SuggestionDecision::Accepted, SuggestionDecision::Rejected, SuggestionDecision::Expired]);

it('has no check-in without a goal', function () use ($assertToday) {
    $assertToday(LoggedPerson::byWeek([80, 80]), fn (AssertableInertia $page) => $page
        ->where('goal', null)
        ->where('checkIn', null)
        ->where('weight.pace', 'Your average is steady.')
        ->where('food.balance', null));
});

it('leaves goals and check-ins out for someone tracking only', function () use ($assertToday) {
    $user = LoggedPerson::byWeek([80, 80], profile: ['tracking_only' => true]);
    FoodEntry::factory()->for($user)->create(['date' => '2026-03-10', 'calories' => 700]);

    $assertToday($user, fn (AssertableInertia $page) => $page
        ->missing('goal')
        ->missing('checkIn')
        ->where('weight.pace', 'Your average is steady.')
        ->where('food.totals.calories', 700)
        ->where('food.target', null)
        ->where('food.balance', null));
});

it('says how many calories are left or over', function (?float $eaten, string $balance) use ($assertToday) {
    $user = User::factory()->has(Profile::factory())->create();
    LoggedPerson::startGoal($user);
    $target = $user->activeGoal->currentTarget->calories;

    if ($eaten !== null) {
        FoodEntry::factory()->for($user)->create(['date' => '2026-03-10', 'calories' => $target + $eaten]);
    }

    $assertToday($user, fn (AssertableInertia $page) => $page->where('food.balance', $balance));
})->with([
    'under' => [-865, '865 kcal left'],
    'over a thousand under' => [-1200.5, '1,200.5 kcal left'],
    'on the target' => [0, '0 kcal left'],
    'over' => [120, '120 kcal over'],
    'nothing logged' => [null, '2,000 kcal left'],
]);

it('compares the weekly rate with the goal', function () use ($assertToday) {
    $user = LoggedPerson::byWeek([79.6, 80]);
    LoggedPerson::startGoal($user);

    $assertToday($user, fn (AssertableInertia $page) => $page
        ->where('weight.pace', 'Falling 0.5% a week. A cut aims to lose 0.5% to 1%.'));
});

it('has no pace with too few weigh-ins', function () use ($assertToday) {
    $user = LoggedPerson::byWeek([80, 80], weighIns: 2);
    LoggedPerson::startGoal($user);

    $assertToday($user, fn (AssertableInertia $page) => $page->where('weight.pace', null));
});

it('charts four weeks of my own weigh-ins with their averages', function () use ($assertToday) {
    $user = LoggedPerson::byWeek([80, 81, 82, 83, 84]);
    WeighIn::factory()->create(['date' => '2026-03-09', 'weight_kg' => 120]);

    $assertToday($user, fn (AssertableInertia $page) => $page
        ->has('weight.points', 27) // 11 February to 9 March: today has none yet
        ->where('weight.points.0.date', '2026-02-11')
        ->where('weight.points.0.weightKg', 83)
        // 5 to 9 February at 84 kg, 10 and 11 February at 83 kg.
        ->where('weight.points.0.average', 83.7)
        ->where('weight.points.26.date', '2026-03-09')
        ->where('weight.points.26.average', 80));
});

it('keeps the check-in, the pace and the weight on today while a past day is shown', function () use ($assertToday) {
    $user = LoggedPerson::byWeek([79.6, 80], eaten: 1500);
    LoggedPerson::startGoal($user);

    $assertToday($user, fn (AssertableInertia $page) => $page
        ->where('today', '2026-03-10')
        ->where('food.date', '2026-03-05')
        ->where('food.balance', fn (string $balance) => str_ends_with($balance, ' kcal left'))
        ->where('checkIn.state', 'ready')
        ->where('weight.pace', 'Falling 0.5% a week. A cut aims to lose 0.5% to 1%.'), ['date' => '2026-03-05']);
});

it('leaves the aim of a cut out while it advises to stop that cut', function () use ($assertToday) {
    $user = LoggedPerson::byWeek([59.7, 60], profile: ['height_cm' => 182]);
    LoggedPerson::startGoal($user);

    $assertToday($user, fn (AssertableInertia $page) => $page
        ->where('stopCut', true)
        ->where('weight.pace', 'Falling 0.5% a week.'));
});

it('doesn\'t put a lower target forward once weight is too low to accept it', function (CheckInResult $result, ?int $calories) use ($assertToday) {
    $user = LoggedPerson::byWeek([59.7, 60], profile: ['height_cm' => 182]);
    $goal = LoggedPerson::startGoal($user, daysAgo: 60);
    CheckIn::factory()->for($goal)->suggesting()->create(['date' => '2026-03-01', 'result' => $result]);

    $assertToday($user, fn (AssertableInertia $page) => $page
        ->where('checkIn.state', 'suggestion')
        ->where('checkIn.latest.calories', $calories));
})->with(['eat less' => [CheckInResult::Lower, null], 'eat more' => [CheckInResult::Raise, 1752]]);
