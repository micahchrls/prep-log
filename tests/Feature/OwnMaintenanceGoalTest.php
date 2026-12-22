<?php

use App\Models\FoodEntry;
use App\Models\Profile;
use App\Models\User;
use App\Models\WeighIn;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia;

beforeEach(fn () => $this->travelTo('2026-03-10 12:00:00'));

/**
 * Someone holding 80 kg on the given calories, with food logged on the given number of days.
 */
function steadyPerson(int $calories, int $days): User
{
    $user = User::factory()->has(Profile::factory())->create();

    foreach (['2026-02-24', '2026-02-27', '2026-03-02', '2026-03-04', '2026-03-06', '2026-03-09'] as $date) {
        WeighIn::factory()->for($user)->create(['date' => $date, 'weight_kg' => 80]);
    }

    // Two entries a day, so that days are added up and not counted twice.
    for ($day = 0; $day < $days; $day++) {
        FoodEntry::factory()->for($user)->count(2)->create([
            'date' => CarbonImmutable::parse('2026-03-09')->subDays($day),
            'calories' => $calories / 2,
        ]);
    }

    return $user;
}

it('works maintenance out from the logs when there is enough data', function () {
    $user = steadyPerson(2600, days: 10);
    FoodEntry::factory()->create(['date' => '2026-03-09', 'calories' => 9000]); // someone else's

    $this->actingAs($user)->post(route('goals.store'), ['type' => 'cut']);

    // 80% of 2,600 is 2,080.
    expect($user->activeGoal()->sole()->currentTarget?->calories)->toBeBetween(2080, 2083);

    $this->get(route('goal'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('goal.target.workings.maintenanceFrom', 'logs')
        ->where('goal.target.workings.maintenanceCalories', 2600)
        ->where('options.0.workings.maintenanceFrom', 'logs'));
});

it('uses the formula when there is less data', function () {
    $user = steadyPerson(2600, days: 9);

    $this->actingAs($user)->post(route('goals.store'), ['type' => 'cut']);

    expect($user->activeGoal()->sole()->currentTarget?->calories)->toBe(2234);

    $this->get(route('goal'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('goal.target.workings.maintenanceFrom', 'formula')
        ->where('goal.target.workings.maintenanceCalories', 2788));
});

it('ends the 14 days yesterday in the person\'s timezone', function (string $timezone, string $from) {
    // 11 March in Auckland, still 10 March in Los Angeles. The tenth day of food is 10 March.
    $this->travelTo('2026-03-10 23:30:00');
    $user = steadyPerson(2600, days: 9);
    $user->profile->update(['timezone' => $timezone]);
    FoodEntry::factory()->for($user)->create(['date' => '2026-03-10', 'calories' => 2600]);
    WeighIn::factory()->for($user)->create(['date' => '2026-02-25', 'weight_kg' => 80]);

    $this->actingAs($user)
        ->get(route('goal'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('options.0.workings.maintenanceFrom', $from));
})->with([
    'ahead of UTC' => ['Pacific/Auckland', 'logs'],
    'behind UTC' => ['America/Los_Angeles', 'formula'],
]);
