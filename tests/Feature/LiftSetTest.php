<?php

use App\Models\Exercise;
use App\Models\LiftSet;
use App\Models\Profile;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

beforeEach(fn () => $this->travelTo('2026-03-10 12:00:00'));

/**
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function setDetails(array $changes = []): array
{
    return [
        'exercise_id' => Exercise::query()->firstWhere('name', 'Bench Press')?->id,
        'date' => '2026-03-10',
        'weight_kg' => '82.5',
        'reps' => '5',
        'rpe' => '8.5',
        'count' => '1',
        ...$changes,
    ];
}

function lifter(string $timezone = 'UTC'): User
{
    return User::factory()->has(Profile::factory()->state(['timezone' => $timezone]))->create();
}

it('adds several equal sets at once', function () {
    $user = lifter();

    $this->actingAs($user)
        ->from(route('lifts', ['date' => '2020-01-05']))
        ->post(route('lift-sets.store'), setDetails(['count' => '3', 'date' => '2020-01-05']))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('lifts', ['date' => '2020-01-05']));

    expect($user->liftSets()->count())->toBe(3);
    $this->assertDatabaseHas('lift_sets', [
        'user_id' => $user->id, 'date' => '2020-01-05', 'weight_kg' => 82.5, 'reps' => 5, 'rpe' => 8.5,
    ]);
});

it('takes a set without RPE', function () {
    $user = lifter();

    $this->actingAs($user)->post(route('lift-sets.store'), setDetails(['rpe' => '']))->assertSessionHasNoErrors();

    expect($user->liftSets()->sole()->rpe)->toBeNull();
});

it('takes no added weight only for a bodyweight exercise', function (string $exercise, bool $accepted) {
    $this->actingAs(lifter())->post(route('lift-sets.store'), setDetails([
        'exercise_id' => Exercise::query()->firstWhere('name', $exercise)->id,
        'weight_kg' => '0',
    ]));

    $this->assertDatabaseCount('lift_sets', $accepted ? 1 : 0);
})->with([['Pull-up', true], ['Bench Press', false]]);

it('refuses a set that is incomplete, impossible or in the future', function (string $field, string $value) {
    $this->actingAs(lifter())
        ->post(route('lift-sets.store'), setDetails([$field => $value]))
        ->assertSessionHasErrors($field);

    $this->assertDatabaseEmpty('lift_sets');
})->with([
    'tomorrow' => ['date', '2026-03-11'],
    'no exercise' => ['exercise_id', ''],
    'unknown exercise' => ['exercise_id', '999999'],
    'exercise that is not a number' => ['exercise_id', 'bench'],
    'negative weight' => ['weight_kg', '-1'],
    'absurd weight' => ['weight_kg', '100000'],
    'no reps' => ['reps', '0'],
    'part of a rep' => ['reps', '2.5'],
    'RPE under 1' => ['rpe', '0.5'],
    'RPE over 10' => ['rpe', '10.5'],
    'RPE between half steps' => ['rpe', '8.2'],
    'no sets' => ['count', '0'],
    'far too many sets' => ['count', '500'],
]);

it('refuses another person\'s exercise', function () {
    $exercise = Exercise::factory()->for(lifter())->create();

    $this->actingAs(lifter())
        ->post(route('lift-sets.store'), setDetails(['exercise_id' => $exercise->id]))
        ->assertSessionHasErrors('exercise_id');
});

it('decides what is a future set in the person\'s timezone', function (string $timezone, bool $accepted) {
    $this->travelTo('2026-03-10 23:30:00');

    $this->actingAs(lifter($timezone))->post(route('lift-sets.store'), setDetails(['date' => '2026-03-11']));

    $this->assertDatabaseCount('lift_sets', $accepted ? 1 : 0);
})->with([
    'ahead of UTC' => ['Pacific/Auckland', true],
    'behind UTC' => ['America/Los_Angeles', false],
]);

it('edits one set and leaves its equals alone', function () {
    $user = lifter();
    $this->actingAs($user)->post(route('lift-sets.store'), setDetails(['count' => '2']));
    [$first, $second] = $user->liftSets()->orderBy('id')->get()->all();

    $this->put(route('lift-sets.update', $first), setDetails(['reps' => '4', 'date' => '2026-03-09']))
        ->assertSessionHasNoErrors();

    expect($first->refresh()->reps)->toBe(4)
        ->and($first->date->toDateString())->toBe('2026-03-09')
        ->and($second->refresh()->reps)->toBe(5);
});

it('deletes a set', function () {
    $user = lifter();
    $set = LiftSet::factory()->for($user)->create();

    $this->actingAs($user)->delete(route('lift-sets.destroy', $set))->assertRedirect();

    $this->assertModelMissing($set);
});

it('returns not found for another person\'s set', function () {
    $set = LiftSet::factory()->create(['reps' => 7]);
    $this->actingAs(lifter());

    $this->put(route('lift-sets.update', $set), setDetails())->assertNotFound();
    $this->delete(route('lift-sets.destroy', $set))->assertNotFound();
    $this->delete('/lift-sets/99999999999999999999')->assertNotFound();

    expect($set->refresh()->reps)->toBe(7);
});

it('shows only the person\'s own sets of the chosen day, high reps included', function () {
    $user = lifter();
    LiftSet::factory()->for($user)->create(['date' => '2026-03-08', 'reps' => 20]);
    LiftSet::factory()->for($user)->create(['date' => '2026-03-10']);
    LiftSet::factory()->create(['date' => '2026-03-08']);
    $this->actingAs($user);

    $this->get(route('lifts', ['date' => '2026-03-08']))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('date', '2026-03-08')
        ->has('sets', 1)
        ->where('sets.0.reps', 20));
    $this->get(route('lifts', ['date' => '2026-03-11']))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('date', '2026-03-10'));
});

it('opens on the person\'s own today', function (string $timezone, string $today) {
    $this->travelTo('2026-03-10 23:30:00');

    $this->actingAs(lifter($timezone))->get(route('lifts'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('today', $today)
        ->where('date', $today));
})->with([
    'ahead of UTC' => ['Pacific/Auckland', '2026-03-11'],
    'behind UTC' => ['America/Los_Angeles', '2026-03-10'],
]);
