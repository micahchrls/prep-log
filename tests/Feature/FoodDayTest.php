<?php

use App\Models\FoodEntry;
use App\Models\Profile;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

beforeEach(fn () => $this->travelTo('2026-03-10 12:00:00'));

it('adds up the entries of the day', function () {
    $user = User::factory()->has(Profile::factory())->create();
    FoodEntry::factory()->for($user)->create([
        'date' => '2026-03-10', 'name' => 'Eggs', 'calories' => 200.1, 'protein' => 12.1, 'carbs' => 1.1, 'fat' => 15,
    ]);
    FoodEntry::factory()->for($user)->create([
        'date' => '2026-03-10', 'name' => 'Toast', 'is_estimate' => true, 'calories' => 100.2, 'protein' => 4.2, 'carbs' => 20.2, 'fat' => 1.5,
    ]);
    FoodEntry::factory()->for($user)->create(['date' => '2026-03-09', 'calories' => 5000]);
    FoodEntry::factory()->create(['date' => '2026-03-10', 'calories' => 5000]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('food.date', '2026-03-10')
            ->where('food.totals.calories', 300.3)
            ->where('food.totals.protein', 16.3)
            ->where('food.totals.carbs', 21.3)
            ->where('food.totals.fat', 16.5)
            ->has('food.entries', 2)
            ->where('food.entries.0.name', 'Eggs')
            ->where('food.entries.0.isEstimate', false)
            ->where('food.entries.1.isEstimate', true)
            ->where('food.entries.1.calories', 100.2));
});

it('shows the food of a chosen past day', function () {
    $user = User::factory()->has(Profile::factory())->create();
    FoodEntry::factory()->for($user)->create(['date' => '2026-03-10', 'calories' => 300]);
    FoodEntry::factory()->for($user)->create(['date' => '2026-03-01', 'calories' => 400]);

    $this->actingAs($user)
        ->get(route('dashboard', ['date' => '2026-03-01']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('today', '2026-03-10')
            ->where('food.date', '2026-03-01')
            ->where('food.totals.calories', 400));
});

it('shows today when the chosen day is unusable', function (mixed $date) {
    $this->actingAs(User::factory()->has(Profile::factory())->create())
        ->get(route('dashboard', ['date' => $date]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->where('food.date', '2026-03-10'));
})->with([
    'in the future' => '2026-03-11',
    'not a date' => 'yesterday',
    'a list' => [['2026-03-01']],
]);

it('has no totals for a day without entries', function () {
    $this->actingAs(User::factory()->has(Profile::factory())->create())
        ->get(route('dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('food.entries', 0)
            ->where('food.totals', null));
});

it('opens on the day it is for the person', function (string $timezone, string $today) {
    $this->travelTo('2026-03-10 23:30:00');

    $this->actingAs(User::factory()->has(Profile::factory()->state(['timezone' => $timezone]))->create())
        ->get(route('dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('food.date', $today));
})->with([
    'ahead of UTC' => ['Pacific/Auckland', '2026-03-11'],
    'behind UTC' => ['America/Los_Angeles', '2026-03-10'],
]);
