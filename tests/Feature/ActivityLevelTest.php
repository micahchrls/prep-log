<?php

use App\Enums\GoalType;
use App\Guidance\Rules;
use App\Models\Goal;
use App\Models\Profile;
use App\Models\Target;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

const ACTIVITY_LEVELS = [
    ['value' => 'sitting', 'text' => 'Mostly sitting: desk job, 0 to 2 workouts a week'],
    ['value' => 'light', 'text' => 'Light: desk job with 3 to 5 workouts a week, or on your feet part of the day'],
    ['value' => 'active', 'text' => 'Active: on your feet most of the day, or part of it with 6 to 7 workouts'],
    ['value' => 'very_active', 'text' => 'Very active: physical job, or long hard training most days'],
];

it('says on set-up how many workouts each activity level means', function () {
    $this->actingAs(User::factory()->create())->get(route('setup.create'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('activityLevels', ACTIVITY_LEVELS));
});

it('says the same on Settings', function () {
    $this->actingAs(User::factory()->has(Profile::factory())->create())->get(route('body-settings.edit'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('activityLevels', ACTIVITY_LEVELS));
});

it('keeps the factor behind each level', function () {
    expect(Rules::ACTIVITY_FACTORS)->toBe(['sitting' => 1.4, 'light' => 1.6, 'active' => 1.8, 'very_active' => 2.0]);
});

it('leaves the current target alone when the level changes', function (string $level) {
    $user = User::factory()->has(Profile::factory())->create();
    $goal = Goal::factory()->for($user)->create(['type' => GoalType::Cut]);
    $target = Target::factory()->for($goal)->create();
    $user->weighIns()->create(['date' => now(), 'weight_kg' => 80]);

    $this->actingAs($user)->put(route('body-settings.update'), [
        'date_of_birth' => '1990-05-20', 'height_cm' => 178, 'formula' => 'male', 'activity_level' => $level, 'timezone' => 'UTC',
    ])->assertSessionHasNoErrors();

    expect($user->profile->fresh()->activity_level->value)->toBe($level)
        ->and(Target::sole()->only(['id', 'calories', 'protein', 'carbs', 'fat']))
        ->toBe($target->only(['id', 'calories', 'protein', 'carbs', 'fat']));
})->with(['sitting', 'active', 'very_active']);
