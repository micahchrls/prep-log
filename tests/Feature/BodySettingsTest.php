<?php

use App\Enums\Formula;
use App\Models\FoodEntry;
use App\Models\Goal;
use App\Models\Profile;
use App\Models\Target;
use App\Models\User;
use App\Models\WeighIn;
use Inertia\Testing\AssertableInertia;

beforeEach(fn () => $this->travelTo('2026-03-10 12:00:00'));

/**
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function bodyDetails(array $changes = []): array
{
    return [
        'date_of_birth' => '1990-05-20',
        'height_cm' => '178',
        'formula' => 'male',
        'activity_level' => 'light',
        'timezone' => 'UTC',
        ...$changes,
    ];
}

/**
 * @param  array<string, mixed>  $target
 */
function personWithTarget(Formula $formula, array $target): User
{
    $user = User::factory()->has(Profile::factory()->state(['formula' => $formula]))->create();
    WeighIn::factory()->for($user)->create(['date' => '2026-03-10', 'weight_kg' => 60]);
    $goal = Goal::factory()->for($user)->create(['started_on' => '2026-02-01']);
    Target::factory()->for($goal)->create(['effective_on' => '2026-02-01', ...$target]);

    return $user;
}

it('shows the details to edit', function () {
    $this->actingAs(User::factory()->has(Profile::factory())->create())
        ->get(route('body-settings.edit'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('details.date_of_birth', '1990-05-20')
            ->where('details.height_cm', 178)
            ->where('details.formula', 'male')
            ->where('trackingOnly', false));
});

it('saves the details and leaves current targets alone', function () {
    $user = personWithTarget(Formula::Male, []);

    $this->actingAs($user)
        ->put(route('body-settings.update'), bodyDetails([
            'date_of_birth' => '1985-01-02', 'height_cm' => '165.5', 'activity_level' => 'active', 'timezone' => 'Europe/Paris',
        ]))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('profiles', [
        'user_id' => $user->id, 'date_of_birth' => '1985-01-02', 'height_cm' => 165.5,
        'activity_level' => 'active', 'timezone' => 'Europe/Paris', 'tracking_only' => false,
    ]);
    expect(Target::query()->sole()->calories)->toBe(2234);
});

it('raises a target below a newly applicable calorie floor', function () {
    // 1,201 kcal, above the floor of the female formula and below the male one.
    $user = personWithTarget(Formula::Female, ['calories' => 1201, 'protein' => 90, 'carbs' => 136, 'fat' => 33]);

    $this->actingAs($user)->put(route('body-settings.update'), bodyDetails(['formula' => 'male']));

    $raised = $user->activeGoal()->sole()->currentTarget;
    expect($raised?->effective_on->toDateString())->toBe('2026-03-10')
        ->and([$raised->protein, $raised->carbs, $raised->fat])->toBe([90, 211, 33]) // the raise goes to carbs
        ->and($raised->calories)->toBe(1501);
});

it('raises a target even when every weigh-in was deleted', function () {
    $user = personWithTarget(Formula::Female, ['calories' => 1201, 'protein' => 90, 'carbs' => 136, 'fat' => 33]);
    $user->weighIns()->delete();

    $this->actingAs($user)->put(route('body-settings.update'), bodyDetails(['formula' => 'male']));

    expect($user->activeGoal()->sole()->currentTarget?->calories)->toBeGreaterThanOrEqual(1500);
});

it('keeps a target that is above the new floor', function () {
    $user = personWithTarget(Formula::Female, ['calories' => 1500, 'protein' => 100, 'carbs' => 185, 'fat' => 40]);

    $this->actingAs($user)->put(route('body-settings.update'), bodyDetails(['formula' => 'male']));

    $this->assertDatabaseCount('targets', 1);
});

it('refuses a date of birth under 18', function () {
    $user = User::factory()->has(Profile::factory())->create();

    $this->actingAs($user)
        ->put(route('body-settings.update'), bodyDetails(['date_of_birth' => '2008-03-11']))
        ->assertSessionHasErrors('date_of_birth');

    expect($user->profile()->sole()->date_of_birth->toDateString())->toBe('1990-05-20');
});

it('ends the goal and keeps the logs when someone becomes tracking-only', function () {
    $user = personWithTarget(Formula::Male, []);
    FoodEntry::factory()->for($user)->create();

    $this->actingAs($user)
        ->put(route('health-answer.update'), ['health_condition' => '1'])
        ->assertSessionHasNoErrors();

    expect($user->profile()->sole()->tracking_only)->toBeTrue()
        ->and($user->goals()->sole()->ended_on?->toDateString())->toBe('2026-03-10')
        ->and($user->weighIns()->count())->toBe(1)
        ->and($user->foodEntries()->count())->toBe(1);
});

it('allows a new goal after changing back', function () {
    $user = User::factory()->has(Profile::factory()->trackingOnly())->create();
    WeighIn::factory()->for($user)->create(['date' => '2026-03-10']);

    $this->actingAs($user);
    $this->put(route('health-answer.update'), ['health_condition' => '0'])->assertSessionHasNoErrors();
    $user->unsetRelations();
    $this->post(route('goals.store'), ['type' => 'maintenance'])->assertSessionHasNoErrors();

    expect($user->activeGoal()->exists())->toBeTrue();
});

it('needs a yes or no to the health question', function () {
    $user = User::factory()->has(Profile::factory())->create();

    $this->actingAs($user)
        ->put(route('health-answer.update'), [])
        ->assertSessionHasErrors('health_condition');
});

it('ends a goal on the person\'s own today', function (string $timezone, string $today) {
    $this->travelTo('2026-03-10 23:30:00');
    $user = personWithTarget(Formula::Male, []);
    $user->profile->update(['timezone' => $timezone]);

    $this->actingAs($user)->put(route('health-answer.update'), ['health_condition' => '1']);

    expect($user->goals()->sole()->ended_on?->toDateString())->toBe($today);
})->with([
    'ahead of UTC' => ['Pacific/Auckland', '2026-03-11'],
    'behind UTC' => ['America/Los_Angeles', '2026-03-10'],
]);

it('sends someone who has not finished set-up to do that first', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('body-settings.edit'))
        ->assertRedirect(route('setup.create'));
});
