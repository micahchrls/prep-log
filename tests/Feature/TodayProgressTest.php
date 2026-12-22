<?php

use App\Models\FoodEntry;
use App\Models\Goal;
use App\Models\Profile;
use App\Models\Target;
use App\Models\User;
use App\Models\WeighIn;
use Inertia\Testing\AssertableInertia;

beforeEach(fn () => $this->travelTo('2026-03-10 12:00:00'));

/**
 * @param  array<string, float>  $weights  kg by date
 * @param  array<string, mixed>  $profile
 */
function personWithLogs(array $weights = [], array $profile = []): User
{
    $user = User::factory()->has(Profile::factory()->state($profile))->create();

    foreach ($weights as $date => $kg) {
        WeighIn::factory()->for($user)->create(['date' => $date, 'weight_kg' => $kg]);
    }

    return $user;
}

it('shows the 7-day average and weekly rate', function () {
    $user = personWithLogs([
        '2026-02-24' => 80, '2026-02-27' => 80, '2026-03-02' => 80,
        '2026-03-03' => 79, '2026-03-06' => 79, '2026-03-09' => 79, '2026-03-10' => 78.4,
    ]);

    $this->actingAs($user)->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('weight.average', 78.8) // 6, 9 and 10 March
        ->where('weight.weeklyRate', -1.25)); // the two weeks before today
});

it('leaves out figures the logs can\'t give', function () {
    $user = personWithLogs(['2026-03-01' => 80]);

    $this->actingAs($user)->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('weight.average', null)
        ->where('weight.weeklyRate', null)
        ->where('food.totals', null));
});

it('compares the shown day with the target it had', function () {
    $user = personWithLogs();
    $goal = Goal::factory()->for($user)->create(['started_on' => '2026-03-01']);
    Target::factory()->for($goal)->create(['effective_on' => '2026-03-01', 'calories' => 2234, 'protein' => 160, 'carbs' => 259, 'fat' => 62]);
    $this->actingAs($user);

    $this->post(route('targets.store'), ['protein' => 150, 'carbs' => 200, 'fat' => 60]);

    $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('food.target.calories', 1940)
        ->where('food.target.protein', 150));
    $this->get(route('dashboard', ['date' => '2026-03-09']))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('food.target.calories', 2234));
    $this->get(route('dashboard', ['date' => '2026-02-28']))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('food.target', null));
});

it('shows totals without a target to someone tracking only', function () {
    $user = personWithLogs(profile: ['tracking_only' => true]);
    $goal = Goal::factory()->for($user)->create(['started_on' => '2026-02-01', 'ended_on' => '2026-03-05']);
    Target::factory()->for($goal)->create(['effective_on' => '2026-02-01']);
    FoodEntry::factory()->for($user)->create(['date' => '2026-03-01', 'calories' => 700]);

    $this->actingAs($user)->get(route('dashboard', ['date' => '2026-03-01']))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('food.totals.calories', 700)
        ->where('food.target', null));
});

it('takes the target of the person\'s own today', function (string $timezone, int $protein) {
    $this->travelTo('2026-03-10 23:30:00');
    $user = personWithLogs(profile: ['timezone' => $timezone]);
    $goal = Goal::factory()->for($user)->create(['started_on' => '2026-03-01']);
    Target::factory()->for($goal)->create(['effective_on' => '2026-03-01', 'protein' => 100]);
    Target::factory()->for($goal)->create(['effective_on' => '2026-03-11', 'protein' => 111]);

    $this->actingAs($user)->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('food.target.protein', $protein));
})->with([
    'ahead of UTC' => ['Pacific/Auckland', 111],
    'behind UTC' => ['America/Los_Angeles', 100],
]);
