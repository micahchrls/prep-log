<?php

use App\Enums\MuscleGroup;
use App\Models\Exercise;
use App\Models\Profile;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->has(Profile::factory())->create();
    $this->actingAs($this->user);
});

it('takes a main group for a new exercise, or none', function (?string $group, ?MuscleGroup $saved) {
    $this->post(route('exercises.store'), ['name' => 'Ab Wheel', 'main_group' => $group])->assertSessionHasNoErrors();

    expect($this->user->exercises()->sole()->main_group)->toBe($saved);
})->with([['abs', MuscleGroup::Abs], ['', null], [null, null]]);

it('refuses a group that doesn\'t exist, and never takes helping groups', function () {
    $this->post(route('exercises.store'), ['name' => 'Neck Curl', 'main_group' => 'neck'])->assertSessionHasErrors('main_group');
    $this->assertDatabaseMissing('exercises', ['name' => 'Neck Curl']);

    $this->post(route('exercises.store'), ['name' => 'Ab Wheel', 'helping_groups' => ['lats']])->assertSessionHasNoErrors();
    expect($this->user->exercises()->sole()->helpingGroups())->toBe([]);
});

it('changes the main group later, and only that', function () {
    $exercise = $this->user->exercises()->create(['name' => 'Ab Wheel']);

    $this->put(route('exercises.update', $exercise->id), ['main_group' => 'abs', 'name' => 'Other', 'user_id' => null])->assertSessionHasNoErrors();
    expect($exercise->fresh())->main_group->toBe(MuscleGroup::Abs)->name->toBe('Ab Wheel')->user_id->toBe($this->user->id);

    $this->put(route('exercises.update', $exercise->id), ['main_group' => ''])->assertSessionHasNoErrors();
    expect($exercise->fresh()->main_group)->toBeNull();
});

it('refuses a change without a valid group', function (array $data) {
    $exercise = $this->user->exercises()->create(['name' => 'Ab Wheel', 'main_group' => 'abs']);

    $this->put(route('exercises.update', $exercise->id), $data)->assertSessionHasErrors('main_group');

    expect($exercise->fresh()->main_group)->toBe(MuscleGroup::Abs);
})->with(['nothing' => [[]], 'unknown' => [['main_group' => 'neck']], 'a list' => [['main_group' => ['abs']]]]);

it('changes no starter exercise and nobody else\'s', function (Closure $exercise) {
    $exercise = $exercise();
    $before = $exercise->fresh()->main_group;

    $this->put(route('exercises.update', $exercise->id), ['main_group' => 'calves'])->assertNotFound();

    expect($exercise->fresh()->main_group)->toBe($before);
})->with([
    'starter' => [fn () => Exercise::query()->whereNull('user_id')->where('name', 'Squat')->sole()],
    'someone else\'s' => [fn () => Exercise::factory()->create()],
]);

it('offers the groups for a new exercise, but not to someone tracking only', function (bool $trackingOnly, int $offered) {
    $this->user->profile->update(['tracking_only' => $trackingOnly]);

    expect($this->get(route('lifts'))->assertOk()->inertiaProps('muscleGroups'))->toHaveCount($offered);
})->with([[false, 13], [true, 0]]);

it('refuses to change a group for someone tracking only', function () {
    $this->user->profile->update(['tracking_only' => true]);
    $exercise = $this->user->exercises()->create(['name' => 'Ab Wheel']);

    $this->put(route('exercises.update', $exercise->id), ['main_group' => 'abs'])->assertForbidden();

    expect($exercise->fresh()->main_group)->toBeNull();
});

it('takes no group for a new exercise from someone tracking only, who can still add one', function () {
    $this->user->profile->update(['tracking_only' => true]);

    $this->post(route('exercises.store'), ['name' => 'Ab Wheel', 'main_group' => 'abs'])->assertSessionHasErrors('main_group');
    expect($this->user->exercises()->count())->toBe(0);

    $this->post(route('exercises.store'), ['name' => 'Ab Wheel'])->assertSessionHasNoErrors();
    expect($this->user->exercises()->sole()->main_group)->toBeNull();
});
