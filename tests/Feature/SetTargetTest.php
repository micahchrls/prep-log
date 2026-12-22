<?php

use App\Enums\TargetSource;
use App\Models\Goal;
use App\Models\Profile;
use App\Models\Target;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

beforeEach(fn () => $this->travelTo('2026-03-10 12:00:00'));

/**
 * @param  array<string, mixed>  $profile
 */
function personOnGoal(array $profile = []): User
{
    $user = User::factory()->has(Profile::factory()->state($profile))->create();
    $goal = Goal::factory()->for($user)->create(['started_on' => '2026-02-01']);
    Target::factory()->for($goal)->create(['effective_on' => '2026-02-01']);

    return $user;
}

it('sets a target by hand from today, with calories from its grams', function () {
    $user = personOnGoal();

    $this->actingAs($user)
        ->from(route('goal'))
        ->post(route('targets.store'), ['protein' => '150', 'carbs' => '200', 'fat' => '60'])
        ->assertRedirect(route('goal'))
        ->assertSessionHasNoErrors();

    $target = $user->activeGoal()->sole()->currentTarget;
    expect($target?->calories)->toBe(1940)
        ->and([$target->protein, $target->carbs, $target->fat])->toBe([150, 200, 60])
        ->and($target->source)->toBe(TargetSource::ByHand)
        ->and($target->effective_on->toDateString())->toBe('2026-03-10')
        ->and(Target::query()->where('effective_on', '2026-02-01')->sole()->calories)->toBe(2234);

    $this->get(route('goal'))->assertInertia(fn (AssertableInertia $page) => $page->where('goal.target.calories', 1940));
});

it('uses the last of several targets set on one day', function () {
    $user = personOnGoal();
    $this->actingAs($user);

    $this->post(route('targets.store'), ['protein' => 150, 'carbs' => 200, 'fat' => 60]);
    $this->post(route('targets.store'), ['protein' => 150, 'carbs' => 210, 'fat' => 60]);

    expect($user->activeGoal()->sole()->currentTarget?->carbs)->toBe(210);
});

it('refuses a total below the calorie floor', function (string $formula, int $carbs, bool $accepted) {
    // 100 g protein and 40 g fat are 760 kcal.
    $user = personOnGoal(['formula' => $formula]);

    $response = $this->actingAs($user)
        ->post(route('targets.store'), ['protein' => 100, 'carbs' => $carbs, 'fat' => 40]);

    $accepted ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors('calories');
    expect(Target::query()->count())->toBe($accepted ? 2 : 1);
})->with([
    'female, 1,196 kcal' => ['female', 109, false],
    'female, 1,200 kcal' => ['female', 110, true],
    'male, 1,496 kcal' => ['male', 184, false],
    'male, 1,500 kcal' => ['male', 185, true],
]);

it('refuses grams that are missing, negative, absurd or not whole', function (string $field, string $value) {
    $this->actingAs(personOnGoal())
        ->post(route('targets.store'), ['protein' => '150', 'carbs' => '200', 'fat' => '60', $field => $value])
        ->assertSessionHasErrors($field);

    $this->assertDatabaseCount('targets', 1);
})->with([['protein', ''], ['carbs', '-1'], ['fat', '99999'], ['protein', '150.5']]);

it('needs a goal', function () {
    $this->actingAs(User::factory()->has(Profile::factory())->create())
        ->post(route('targets.store'), ['protein' => 150, 'carbs' => 200, 'fat' => 60])
        ->assertNotFound();

    $this->assertDatabaseEmpty('targets');
});

it('is refused for someone tracking only', function () {
    $this->actingAs(User::factory()->has(Profile::factory()->trackingOnly())->create())
        ->post(route('targets.store'), ['protein' => 150, 'carbs' => 200, 'fat' => 60])
        ->assertForbidden();
});

it('dates a target by the person\'s own today', function (string $timezone, string $today) {
    $this->travelTo('2026-03-10 23:30:00');
    $user = personOnGoal(['timezone' => $timezone]);

    $this->actingAs($user)->post(route('targets.store'), ['protein' => 150, 'carbs' => 200, 'fat' => 60]);

    expect($user->activeGoal()->sole()->currentTarget?->effective_on->toDateString())->toBe($today);
})->with([
    'ahead of UTC' => ['Pacific/Auckland', '2026-03-11'],
    'behind UTC' => ['America/Los_Angeles', '2026-03-10'],
]);

it('replaces a target dated tomorrow after moving to an earlier timezone', function () {
    $this->travelTo('2026-03-10 23:30:00');
    $user = personOnGoal(['timezone' => 'Pacific/Auckland']);
    $this->actingAs($user);
    $this->post(route('targets.store'), ['protein' => 150, 'carbs' => 200, 'fat' => 60]);

    $user->profile->update(['timezone' => 'America/Los_Angeles']);
    $this->post(route('targets.store'), ['protein' => 150, 'carbs' => 220, 'fat' => 60]);

    expect($user->activeGoal()->sole()->currentTarget?->carbs)->toBe(220);
});
