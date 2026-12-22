<?php

use App\Enums\CheckInResult;
use App\Enums\GoalType;
use App\Enums\SuggestionDecision;
use App\Models\CheckIn;
use App\Models\Goal;
use App\Models\Profile;
use App\Models\Target;
use App\Models\User;
use App\Models\WeighIn;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia;

beforeEach(fn () => $this->travelTo('2026-03-29 12:00:00'));

/**
 * Someone 200 cm tall, so that a BMI of 18.5 is 74 kg and one of 20 is 80 kg, with one weigh-in yesterday.
 *
 * @param  array<string, mixed>  $profile
 */
function tallPerson(float $kg, array $profile = []): User
{
    $user = User::factory()->has(Profile::factory()->state(['height_cm' => 200, ...$profile]))->create();
    WeighIn::factory()->for($user)->create(['date' => $user->profile->today()->subDay(), 'weight_kg' => $kg]);

    return $user;
}

/** Start a goal three weeks ago. */
function threeWeeksInto(User $user, GoalType $type = GoalType::Cut): Goal
{
    $startedOn = $user->profile->today()->subDays(21);
    $goal = Goal::factory()->for($user)->create(['type' => $type, 'started_on' => $startedOn]);
    Target::factory()->for($goal)->create(['effective_on' => $startedOn]);

    return $goal;
}

it('warns on the cut option when weight is close to underweight', function (float $kg, bool $warns, bool $refuses) {
    $this->actingAs(tallPerson($kg))->get(route('goal'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('options.0.type', 'cut')
        ->where('options.0.warning', fn (?string $warning): bool => ($warning !== null) === $warns)
        ->where('options.0.refusal', fn (?string $refusal): bool => ($refusal !== null) === $refuses));
})->with([
    'below 18.5' => [73.99, false, true],
    'exactly 18.5' => [74, true, false],
    '19.99' => [79.96, true, false],
    'exactly 20' => [80, false, false],
]);

it('says what to choose instead and when not to cut at all', function () {
    $this->actingAs(tallPerson(75))->get(route('goal'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('options.0.warning', fn (string $warning): bool => str_contains($warning, 'maintenance, recomp or strength')
            && str_contains($warning, 'see a doctor')));
});

it('warns on no other goal', function () {
    $this->actingAs(tallPerson(75))->get(route('goal'))->assertInertia(fn (AssertableInertia $page) => $page
        ->has('options', 5)
        ->where('options.1.warning', null)
        ->where('options.2.warning', null)
        ->where('options.3.warning', null)
        ->where('options.4.warning', null));
});

it('still lets someone start a cut after the warning', function () {
    $user = tallPerson(74);

    $this->actingAs($user)->post(route('goals.store'), ['type' => 'cut'])->assertSessionHasNoErrors();

    expect($user->activeGoal()->sole()->type)->toBe(GoalType::Cut);
});

it('says to stop an underweight cut on Today and Check-in on any day, and changes nothing', function (Closure $arrange) {
    // The only weigh-in of the last 7 days, so a check-in couldn't judge it.
    $user = tallPerson(73.9);
    $goal = threeWeeksInto($user);
    $arrange($goal);
    $before = [$goal->fresh()->toArray(), $goal->targets()->get()->toArray(), $goal->checkIns()->get()->toArray()];
    $this->actingAs($user);

    foreach (['dashboard', 'check-in'] as $screen) {
        $this->get(route($screen))->assertInertia(fn (AssertableInertia $page) => $page->where('stopCut', true));
    }

    expect([$goal->fresh()->toArray(), $goal->targets()->get()->toArray(), $goal->checkIns()->get()->toArray()])->toBe($before);
})->with([
    'with one weigh-in' => [fn () => null],
    'the day after a judged check-in' => [fn (Goal $goal) => CheckIn::factory()->for($goal)->create(['date' => '2026-03-28'])],
    'the day after a target change' => [function (Goal $goal) {
        CheckIn::factory()->for($goal)->create(['date' => '2026-03-20']);
        Target::factory()->for($goal)->create(['effective_on' => '2026-03-28', 'source' => 'by_hand']);
    }],
]);

it('stops saying so once the weight or the goal is safe', function () {
    $user = tallPerson(73.9);
    threeWeeksInto($user);
    $this->actingAs($user);
    $says = fn (bool $stop) => collect(['dashboard', 'check-in'])->each(fn (string $screen) => $this->get(route($screen))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('stopCut', $stop)));

    $says(true);

    $user->weighIns()->update(['weight_kg' => 74]);
    $says(false);

    $user->weighIns()->update(['weight_kg' => 73.9]);
    $this->post(route('goals.store'), ['type' => 'maintenance'])->assertSessionHasNoErrors();
    $says(false);
});

it('says so on no other goal', function (GoalType $type) {
    $user = tallPerson(70);
    threeWeeksInto($user, $type);
    $this->actingAs($user);

    foreach (['dashboard', 'check-in'] as $screen) {
        $this->get(route($screen))->assertInertia(fn (AssertableInertia $page) => $page->where('stopCut', false));
    }
})->with([GoalType::Bulk, GoalType::Recomp, GoalType::Maintenance, GoalType::Strength]);

it('never says so without a goal or to someone tracking only', function () {
    $this->actingAs(tallPerson(70))->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page->where('stopCut', false));

    // Becoming tracking-only ends the goal. This checks the screen even if one were left.
    $trackingOnly = tallPerson(70, ['tracking_only' => true]);
    threeWeeksInto($trackingOnly);
    $this->actingAs($trackingOnly)->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page->missing('stopCut'));
});

it('doesn\'t let an underweight person accept fewer calories suggested earlier', function (float $kg, bool $accepted) {
    $user = tallPerson($kg);
    $goal = threeWeeksInto($user);
    $checkIn = CheckIn::factory()->for($goal)->suggesting()->create(['date' => '2026-03-27']);

    $response = $this->actingAs($user)->put(route('check-ins.decide', $checkIn), ['decision' => 'accepted']);

    $accepted ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors('decision');
    expect($goal->targets()->count())->toBe($accepted ? 2 : 1)
        ->and($checkIn->fresh()->decision)->toBe($accepted ? SuggestionDecision::Accepted : null);
})->with(['below 18.5' => [73.9, false], 'exactly 18.5' => [74, true]]);

it('still lets an underweight person reject fewer calories or accept more', function (CheckInResult $result, SuggestionDecision $decision) {
    $user = tallPerson(73.9);
    $checkIn = CheckIn::factory()->for(threeWeeksInto($user))->suggesting()->create(['date' => '2026-03-27', 'result' => $result]);

    $this->actingAs($user)->put(route('check-ins.decide', $checkIn), ['decision' => $decision->value])->assertSessionHasNoErrors();

    expect($checkIn->fresh()->decision)->toBe($decision);
})->with([
    'reject a lower' => [CheckInResult::Lower, SuggestionDecision::Rejected],
    'accept a raise' => [CheckInResult::Raise, SuggestionDecision::Accepted],
]);

it('follows the person\'s own days near midnight UTC', function (string $timezone, bool $stop) {
    // 29 March in Auckland, where 22 March no longer counts. Still 28 March in Los Angeles, where it does.
    $this->travelTo('2026-03-28 23:30:00');
    $user = User::factory()->has(Profile::factory()->state(['height_cm' => 200, 'timezone' => $timezone]))->create();
    foreach (['2026-03-22' => 90, '2026-03-27' => 73] as $date => $kg) {
        WeighIn::factory()->for($user)->create(['date' => CarbonImmutable::parse($date), 'weight_kg' => $kg]);
    }
    threeWeeksInto($user);
    $this->actingAs($user);

    foreach (['dashboard', 'check-in'] as $screen) {
        $this->get(route($screen))->assertInertia(fn (AssertableInertia $page) => $page->where('stopCut', $stop));
    }
})->with([
    'ahead of UTC' => ['Pacific/Auckland', true],
    'behind UTC' => ['America/Los_Angeles', false],
]);
