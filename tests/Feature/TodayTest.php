<?php

use App\Models\Profile;
use App\Models\User;
use App\Models\WeighIn;
use Inertia\Testing\AssertableInertia;

it("shows the date and weight of the person's own today", function (string $timezone, string $today, int $weight) {
    $this->travelTo('2026-03-10 23:30:00');
    $user = User::factory()->has(Profile::factory()->state(['timezone' => $timezone]))->create();
    WeighIn::factory()->for($user)->create(['date' => '2026-03-10', 'weight_kg' => 80]);
    WeighIn::factory()->for($user)->create(['date' => '2026-03-11', 'weight_kg' => 81]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('today', $today)
            ->where('weightToday', $weight));
})->with([
    'already tomorrow' => ['Asia/Tokyo', '2026-03-11', 81],
    'still today' => ['America/New_York', '2026-03-10', 80],
]);
