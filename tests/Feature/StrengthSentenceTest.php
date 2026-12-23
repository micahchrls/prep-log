<?php

use App\Models\Exercise;
use App\Models\LiftSet;
use App\Models\Profile;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

beforeEach(fn () => $this->travelTo('2026-03-10 12:00:00'));

it('describes the exercise that the chart shows', function () {
    $user = User::factory()->has(Profile::factory())->create();
    $squat = Exercise::factory()->for($user)->create(['name' => 'My Squat']);

    foreach (['2026-02-10' => 100, '2026-03-10' => 110] as $date => $kg) {
        LiftSet::factory()->for($user)->create(['date' => $date, 'weight_kg' => 80, 'reps' => 1]);
        LiftSet::factory()->for($user)->for($squat)->create(['date' => $date, 'weight_kg' => $kg, 'reps' => 1]);
    }

    $this->actingAs($user);
    $this->get(route('lifts', ['exercise' => $squat->id]))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('strength.summary', 'My Squat is up 10.0 kg in four weeks, to 110.0 kg'));
});

it('has no sentence when no set counts', function () {
    $user = User::factory()->has(Profile::factory())->create();
    LiftSet::factory()->for($user)->create(['date' => '2026-03-10', 'reps' => 20]);

    $this->actingAs($user)->get(route('lifts'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('strength.points', [])
        ->where('strength.summary', null));
});
