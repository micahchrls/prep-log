<?php

use App\Models\FoodEntry;
use App\Models\WeighIn;
use Inertia\Testing\AssertableInertia;
use Tests\Support\LoggedPerson;

beforeEach(fn () => $this->travelTo('2026-03-10 12:00:00'));

it('describes the weight of the chosen range', function (string $range, string $sentence) {
    // Full weeks at one weight each, the latest one first. They end yesterday.
    $user = LoggedPerson::byWeek([80, 80, 80, 80, 81, 82, 83, 84, 85, 86, 87, 88, 89, 90]);

    $this->actingAs($user)->get(route('trends', ['range' => $range]))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('weightTrend.summary', $sentence));
})->with([
    // The first average, for 11 February, still holds five days at 81 kg.
    'four weeks' => ['4w', 'Down 0.7 kg in four weeks'],
    'twelve weeks' => ['12w', 'Down 8.7 kg in 12 weeks'],
    'all time' => ['all', 'Down 10.0 kg in 14 weeks'],
]);

it('describes last week\'s calories and protein in every range', function (string $range) {
    $user = LoggedPerson::byWeek([80], eaten: 2000);
    // Two weeks ago and today don't count.
    FoodEntry::factory()->for($user)->create(['date' => '2026-02-28', 'calories' => 9000, 'protein' => 900]);
    FoodEntry::factory()->for($user)->create(['date' => '2026-03-10', 'calories' => 9000, 'protein' => 900]);

    $this->actingAs($user)->get(route('trends', ['range' => $range]))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('intake.caloriesSummary', '2,000 kcal a day last week')
        ->where('intake.proteinSummary', '150 g a day last week'));
})->with(['4w', '12w', 'all']);

it('doesn\'t pass an older week off as last week', function () {
    $user = LoggedPerson::byWeek([]);
    FoodEntry::factory()->for($user)->create(['date' => '2026-02-20', 'calories' => 2000]);

    $this->actingAs($user)->get(route('trends'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('intake.caloriesSummary', 'No food logged last week')
        ->where('weightTrend.summary', null));
});

it('describes only my own weigh-ins', function () {
    $user = LoggedPerson::byWeek([80, 80]);
    WeighIn::factory()->create(['date' => '2026-02-20', 'weight_kg' => 120]);

    $this->actingAs($user)->get(route('trends'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('weightTrend.summary', 'Steady at 80.0 kg over two weeks'));
});

it('says how many days of last week had food', function () {
    $user = LoggedPerson::byWeek([]);

    foreach (['2026-03-03', '2026-03-05', '2026-03-09'] as $date) {
        FoodEntry::factory()->for($user)->create(['date' => $date, 'calories' => 1800]);
    }

    $this->actingAs($user)->get(route('trends'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('intake.caloriesSummary', '1,800 kcal a day last week, on 3 days logged'));
});
