<?php

use App\Models\Profile;
use App\Models\User;
use App\Models\WeighIn;
use Inertia\Testing\AssertableInertia;

beforeEach(fn () => $this->travelTo('2026-03-10 12:00:00'));

/**
 * @param  array<string, float>  $weights  kg by date
 */
function personWeighing(array $weights): User
{
    $user = User::factory()->has(Profile::factory())->create();

    foreach ($weights as $date => $kg) {
        WeighIn::factory()->for($user)->create(['date' => $date, 'weight_kg' => $kg]);
    }

    return $user;
}

it('shows the weigh-ins in the chosen range, oldest first', function (?string $range, array $dates) {
    $user = personWeighing([
        '2026-03-10' => 80,
        '2026-02-11' => 81, // first day of 4 weeks
        '2026-02-10' => 82,
        '2025-12-17' => 83, // first day of 12 weeks
        '2025-12-16' => 84,
        '2020-01-01' => 85,
    ]);
    WeighIn::factory()->create(['date' => '2026-03-09']);

    $this->actingAs($user)
        ->get(route('trends', array_filter(['range' => $range])))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('weightTrend.points', fn ($points) => $points->pluck('date')->all() === $dates));
})->with([
    '4 weeks' => ['4w', ['2026-02-11', '2026-03-10']],
    '4 weeks when none is chosen' => [null, ['2026-02-11', '2026-03-10']],
    '4 weeks when the choice is unknown' => ['decade', ['2026-02-11', '2026-03-10']],
    '12 weeks' => ['12w', ['2025-12-17', '2026-02-10', '2026-02-11', '2026-03-10']],
    'all time' => ['all', ['2020-01-01', '2025-12-16', '2025-12-17', '2026-02-10', '2026-02-11', '2026-03-10']],
]);

it('pairs each weigh-in with the 7-day average for its date', function () {
    $user = personWeighing([
        '2026-03-04' => 80.0,
        '2026-03-07' => 81.0,
        '2026-03-10' => 82.6,
    ]);

    $this->actingAs($user)
        ->get(route('trends'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('weightTrend.points.0.average', 80)
            ->where('weightTrend.points.1.average', 80.5)
            ->where('weightTrend.points.2.weightKg', 82.6)
            ->where('weightTrend.points.2.average', 81.2));
});

it('counts weigh-ins from just before the range in its first averages', function () {
    $user = personWeighing([
        '2026-02-10' => 84.0, // the day before 4 weeks start
        '2026-02-11' => 80.0,
    ]);

    $this->actingAs($user)
        ->get(route('trends', ['range' => '4w']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('weightTrend.points', 1)
            ->where('weightTrend.points.0.average', 82));
});

it('opens without any weigh-ins', function () {
    $this->actingAs(personWeighing([]))
        ->get(route('trends'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->has('weightTrend.points', 0));
});
