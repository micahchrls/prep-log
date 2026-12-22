<?php

use App\Models\Exercise;
use App\Models\Profile;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

/**
 * @return array{User, list<int>} someone with that many key lifts, and starter exercises they haven't chosen
 */
function personWithKeyLifts(int $count): array
{
    $user = User::factory()->has(Profile::factory())->create();
    $ids = Exercise::query()->whereNull('user_id')->orderBy('id')->pluck('id')->all();
    $user->keyLifts()->attach(array_slice($ids, 0, $count));

    return [$user, array_slice($ids, $count)];
}

it('chooses up to six key lifts and refuses a seventh', function () {
    [$user, $others] = personWithKeyLifts(5);
    $this->actingAs($user);

    $this->post(route('key-lifts.store'), ['exercise_id' => $others[0]])->assertSessionHasNoErrors();
    $this->post(route('key-lifts.store'), ['exercise_id' => $others[1]])->assertSessionHasErrors('exercise_id');

    expect($user->keyLifts()->count())->toBe(6);
    $this->get(route('lifts'))->assertInertia(fn (AssertableInertia $page) => $page->has('keyLiftIds', 6));
});

it('keeps a key lift once when it is chosen twice', function () {
    [$user] = personWithKeyLifts(6);

    $this->actingAs($user)
        ->post(route('key-lifts.store'), ['exercise_id' => $user->keyLifts()->first()->id])
        ->assertSessionHasNoErrors();

    expect($user->keyLifts()->count())->toBe(6);
});

it('removes a key lift, only for that person', function () {
    [$user] = personWithKeyLifts(1);
    [$other] = personWithKeyLifts(1);

    $this->actingAs($user)->delete(route('key-lifts.destroy', $user->keyLifts()->first()))->assertRedirect();

    expect($user->keyLifts()->count())->toBe(0)
        ->and($other->keyLifts()->count())->toBe(1);
});

it('refuses another person\'s exercise as a key lift', function () {
    [$user] = personWithKeyLifts(0);

    $this->actingAs($user)
        ->post(route('key-lifts.store'), ['exercise_id' => Exercise::factory()->for(User::factory())->create()->id])
        ->assertSessionHasErrors('exercise_id');
});

it('returns not found when removing an exercise that is not the person\'s key lift', function () {
    [$user, $others] = personWithKeyLifts(1);

    $this->actingAs($user)->delete(route('key-lifts.destroy', $others[0]))->assertNotFound();

    expect($user->keyLifts()->count())->toBe(1);
});
