<?php

use App\Models\Exercise;
use App\Models\LiftSet;
use App\Models\Profile;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

function personWithExercise(string $name): User
{
    return User::factory()->has(Profile::factory())->has(Exercise::factory()->state(['name' => $name]))->create();
}

it('offers the starter exercises, with bodyweight ones marked', function () {
    $this->actingAs(personWithExercise('Zercher Squat'))->get(route('lifts'))->assertInertia(function (AssertableInertia $page) {
        $exercises = collect($page->toArray()['props']['exercises']);

        expect($exercises->pluck('name'))->toContain('Bench Press', 'Deadlift', 'Calf Raise', 'Skull Crusher', 'Zercher Squat')
            ->and($exercises->where('isBodyweight', true)->pluck('name')->sort()->values()->all())
            ->toBe(['Chin-up', 'Dip', 'Pull-up'])
            ->and($exercises)->toHaveCount(40);
    });
});

it('adds the person\'s own exercise', function () {
    $user = User::factory()->has(Profile::factory())->create();

    $this->actingAs($user)
        ->post(route('exercises.store'), ['name' => '  Muscle-up ', 'is_bodyweight' => '1'])
        ->assertSessionHasNoErrors();
    $this->post(route('exercises.store'), ['name' => 'Zercher Squat'])->assertSessionHasNoErrors();

    $this->assertDatabaseHas('exercises', ['user_id' => $user->id, 'name' => 'Muscle-up', 'is_bodyweight' => true]);
    $this->assertDatabaseHas('exercises', ['user_id' => $user->id, 'name' => 'Zercher Squat', 'is_bodyweight' => false]);
});

it('refuses a name already in the person\'s list, in any letter case', function (string $name) {
    $user = personWithExercise('Élan Row');

    $this->actingAs($user)
        ->post(route('exercises.store'), ['name' => $name])
        ->assertSessionHasErrors('name');

    expect($user->exercises()->count())->toBe(1);
})->with(['starter' => 'bench PRESS', 'own' => 'élan row', 'extra spaces' => 'Élan   Row', 'empty' => '']);

it('hides an exercise from everyone else, who can use the same name', function () {
    personWithExercise('Zercher Squat');
    $other = User::factory()->has(Profile::factory())->create();
    $this->actingAs($other);

    $this->get(route('lifts'))->assertInertia(fn (AssertableInertia $page) => expect(
        collect($page->toArray()['props']['exercises'])->pluck('name')
    )->not->toContain('Zercher Squat'));
    $this->post(route('exercises.store'), ['name' => 'zercher squat'])->assertSessionHasNoErrors();
});

it('deletes exercises, sets and key lifts with the account, and nothing else', function () {
    $user = personWithExercise('Zercher Squat');
    $own = $user->exercises()->sole();
    LiftSet::factory()->for($user)->for($own)->create();
    $user->keyLifts()->attach($own);
    $someoneElses = LiftSet::factory()->create();
    $exercisesBefore = Exercise::query()->count();

    $this->actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasNoErrors();

    $this->assertModelMissing($own);
    $this->assertDatabaseEmpty('key_lifts');
    expect(LiftSet::query()->pluck('id')->all())->toBe([$someoneElses->id])
        ->and(Exercise::query()->count())->toBe($exercisesBefore - 1);
});
