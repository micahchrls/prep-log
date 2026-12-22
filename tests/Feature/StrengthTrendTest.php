<?php

use App\Models\Exercise;
use App\Models\LiftSet;
use App\Models\Profile;
use App\Models\User;
use App\Models\WeighIn;
use Inertia\Testing\AssertableInertia;

beforeEach(fn () => $this->travelTo('2026-03-10 12:00:00'));

function logSet(User $user, string $exercise, string $date, float $weightKg, int $reps): Exercise
{
    $exercise = Exercise::query()->firstWhere('name', $exercise);
    LiftSet::factory()->for($user)->for($exercise)->create(['date' => $date, 'weight_kg' => $weightKg, 'reps' => $reps]);

    return $exercise;
}

it('charts the best e1RM of each date for the chosen exercise', function () {
    $user = User::factory()->has(Profile::factory())->create();
    logSet($user, 'Squat', '2026-03-09', 140, 1);
    $bench = logSet($user, 'Bench Press', '2026-03-01', 90, 10);
    logSet($user, 'Bench Press', '2026-03-01', 100, 1);
    logSet($user, 'Bench Press', '2026-03-04', 60, 20);
    logSet($user, 'Bench Press', '2026-03-08', 82.5, 5);
    logSet(User::factory()->create(), 'Bench Press', '2026-03-05', 200, 1);

    $this->actingAs($user)->get(route('lifts', ['exercise' => $bench->id]))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('strength.exerciseId', $bench->id)
        ->where('strength.points', [
            ['date' => '2026-03-01', 'e1rm' => 120],
            ['date' => '2026-03-08', 'e1rm' => 96.3],
        ]));
});

it('adds body weight for a bodyweight exercise', function () {
    $user = User::factory()->has(Profile::factory())->create();
    WeighIn::factory()->for($user)->create(['date' => '2026-02-01', 'weight_kg' => 80]);
    $pullUp = logSet($user, 'Pull-up', '2026-03-01', 10, 6);

    $this->actingAs($user)->get(route('lifts', ['exercise' => $pullUp->id]))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('strength.points', [['date' => '2026-03-01', 'e1rm' => 108]]));
});

it('shows a logged exercise when the address names none that has sets', function (mixed $exercise) {
    $user = User::factory()->has(Profile::factory())->create();
    $squat = logSet($user, 'Squat', '2026-03-09', 140, 1);

    $this->actingAs($user)->get(route('lifts', ['exercise' => $exercise]))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('strength.exerciseId', $squat->id));
})->with(['nothing' => null, 'nonsense' => 'bench', 'a list' => [['1']], 'one without sets' => '1']);

it('has no trend before any set', function () {
    $this->actingAs(User::factory()->has(Profile::factory())->create())
        ->get(route('lifts'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('strength', null));
});
