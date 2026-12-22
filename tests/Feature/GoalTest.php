<?php

use App\Enums\GoalType;
use App\Enums\TargetSource;
use App\Models\Goal;
use App\Models\Profile;
use App\Models\Target;
use App\Models\User;
use App\Models\WeighIn;
use Illuminate\Database\UniqueConstraintViolationException;
use Inertia\Testing\AssertableInertia;

beforeEach(fn () => $this->travelTo('2026-03-10 12:00:00'));

it('starts a goal with a target from today', function (string $type, int $calories) {
    // 178 cm, 35 years, male, light activity: 2,788 kcal maintenance at 80 kg.
    $user = User::factory()->has(Profile::factory())->create();
    WeighIn::factory()->for($user)->create(['date' => '2026-03-03', 'weight_kg' => 100]); // too old to count
    WeighIn::factory()->for($user)->create(['date' => '2026-03-04', 'weight_kg' => 79]);
    WeighIn::factory()->for($user)->create(['date' => '2026-03-10', 'weight_kg' => 81]);

    $this->actingAs($user)
        ->post(route('goals.store'), ['type' => $type])
        ->assertRedirect(route('goal'));

    $goal = $user->goals()->sole();
    expect($goal->type->value)->toBe($type)
        ->and($goal->started_on->toDateString())->toBe('2026-03-10')
        ->and($goal->ended_on)->toBeNull()
        ->and($goal->starting_weight_kg)->toBe(80.0);

    $target = $goal->targets()->sole();
    expect($target->calories)->toBe($calories)
        ->and($target->protein * 4 + $target->carbs * 4 + $target->fat * 9)->toBe($calories)
        ->and($target->effective_on->toDateString())->toBe('2026-03-10')
        ->and($target->source)->toBe(TargetSource::Start);
})->with([
    ['cut', 2234], ['bulk', 3069], ['recomp', 2789], ['maintenance', 2789], ['strength', 2929],
]);

it('uses the latest weigh-in when the last 7 days have none', function () {
    $user = User::factory()->has(Profile::factory())->create();
    WeighIn::factory()->for($user)->create(['date' => '2025-11-01', 'weight_kg' => 90]);
    WeighIn::factory()->for($user)->create(['date' => '2026-03-03', 'weight_kg' => 80]);

    $this->actingAs($user)->post(route('goals.store'), ['type' => 'cut']);

    expect($user->goals()->sole()->starting_weight_kg)->toBe(80.0);
});

it('asks for a weigh-in first when there is none', function () {
    $user = User::factory()->has(Profile::factory())->create();

    $this->actingAs($user)->get(route('goal'))->assertOk();
    $this->post(route('goals.store'), ['type' => 'cut'])->assertSessionHasErrors('type');

    $this->assertDatabaseEmpty('goals');
});

it('ends the current goal when another one starts', function () {
    $user = User::factory()->has(Profile::factory())->create();
    WeighIn::factory()->for($user)->create(['date' => '2026-03-10', 'weight_kg' => 80]);
    $cut = Goal::factory()->for($user)->create(['type' => GoalType::Cut, 'started_on' => '2026-01-05']);
    $someoneElses = Goal::factory()->create();

    $this->actingAs($user)->post(route('goals.store'), ['type' => 'maintenance'])->assertSessionHasNoErrors();

    expect($cut->refresh()->ended_on?->toDateString())->toBe('2026-03-10')
        ->and($user->activeGoal()->sole()->type)->toBe(GoalType::Maintenance)
        ->and($someoneElses->refresh()->ended_on)->toBeNull();

    $this->get(route('goal'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('goal.type', 'maintenance')
        ->has('pastGoals', 1)
        ->where('pastGoals.0.type', 'cut')
        ->where('pastGoals.0.startedOn', '2026-01-05')
        ->where('pastGoals.0.endedOn', '2026-03-10'));
});

it('allows only one goal without an end date', function () {
    $user = User::factory()->create();
    Goal::factory()->for($user)->create();

    expect(fn () => Goal::factory()->for($user)->create())
        ->toThrow(UniqueConstraintViolationException::class);
});

it('refuses a cut below a BMI of 18.5 and says why', function () {
    // 58.61 kg is a BMI of 18.5 at 178 cm. The latest weigh-in alone is above it, the average isn't.
    $user = User::factory()->has(Profile::factory())->create();
    WeighIn::factory()->for($user)->create(['date' => '2026-03-09', 'weight_kg' => 57]);
    WeighIn::factory()->for($user)->create(['date' => '2026-03-10', 'weight_kg' => 59]);

    $this->actingAs($user);
    $this->post(route('goals.store'), ['type' => 'cut'])->assertSessionHasErrors(['type']);
    expect(session('errors')->first('type'))->toContain('BMI');
    $this->assertDatabaseEmpty('goals');

    $this->post(route('goals.store'), ['type' => 'bulk'])->assertSessionHasNoErrors();
    $this->assertDatabaseCount('goals', 1);
});

it('refuses an unknown goal', function () {
    $user = User::factory()->has(Profile::factory())->create();
    WeighIn::factory()->for($user)->create(['date' => '2026-03-10']);

    $this->actingAs($user)->post(route('goals.store'), ['type' => 'shred'])->assertSessionHasErrors('type');
});

it('shows the current target with how it was worked out, and what each goal would give', function () {
    $user = User::factory()->has(Profile::factory())->create();
    WeighIn::factory()->for($user)->create(['date' => '2026-03-10', 'weight_kg' => 80]);
    $this->actingAs($user)->post(route('goals.store'), ['type' => 'cut']);

    // The saved explanation stays as it was when weight changes.
    WeighIn::query()->update(['weight_kg' => 100]);

    $this->get(route('goal'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('goal.type', 'cut')
        ->where('goal.target.calories', 2234)
        ->where('goal.target.protein', 160)
        ->where('goal.target.workings.weightKg', 80)
        ->where('goal.target.workings.maintenanceCalories', 2788)
        ->where('goal.target.workings.caloriesChange', -20)
        ->has('options', 5)
        ->where('options.0.type', 'cut')
        ->where('options.0.workings.weightKg', 100));
});

it('shows and gives no goal or targets to someone tracking only', function () {
    $user = User::factory()->has(Profile::factory()->trackingOnly())->create();
    WeighIn::factory()->for($user)->create(['date' => '2026-03-10', 'weight_kg' => 80]);

    $this->actingAs($user);
    $this->post(route('goals.store'), ['type' => 'maintenance'])->assertForbidden();
    $this->assertDatabaseEmpty('goals');
    $this->assertDatabaseEmpty('targets');

    $this->get(route('goal'))->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->where('trackingOnly', true)
        ->missing('goal')
        ->missing('options'));
});

it('starts a goal on the day it is for the person', function (string $timezone, string $today) {
    $this->travelTo('2026-03-10 23:30:00');
    $user = User::factory()->has(Profile::factory()->state(['timezone' => $timezone]))->create();
    WeighIn::factory()->for($user)->create(['date' => '2026-03-09', 'weight_kg' => 80]);

    $this->actingAs($user)->post(route('goals.store'), ['type' => 'cut']);

    $goal = $user->goals()->sole();
    expect($goal->started_on->toDateString())->toBe($today)
        ->and($goal->targets()->sole()->effective_on->toDateString())->toBe($today);
})->with([
    'ahead of UTC' => ['Pacific/Auckland', '2026-03-11'],
    'behind UTC' => ['America/Los_Angeles', '2026-03-10'],
]);

it('deletes goals and targets with the account', function () {
    $user = User::factory()->has(Profile::factory())->create();
    Target::factory()->for(Goal::factory()->for($user))->create();
    $someoneElses = Target::factory()->create();

    $this->actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasNoErrors();

    expect(Goal::query()->pluck('id')->all())->toBe([$someoneElses->goal_id])
        ->and(Target::query()->pluck('id')->all())->toBe([$someoneElses->id]);
});

it('shows the current goal on Today, except to someone tracking only', function () {
    $user = User::factory()->has(Profile::factory())->create();
    $this->actingAs($user);
    $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page->where('goal', null));

    Goal::factory()->for($user)->create(['type' => GoalType::Bulk]);
    $user->unsetRelations();
    $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page->where('goal.type', 'bulk'));

    $user->profile->update(['tracking_only' => true]);
    $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page->missing('goal'));
});
