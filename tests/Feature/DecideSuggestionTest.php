<?php

use App\Enums\GoalType;
use App\Enums\SuggestionDecision;
use App\Enums\TargetSource;
use App\Models\CheckIn;
use App\Models\FoodEntry;
use App\Models\Goal;
use App\Models\Profile;
use App\Models\Target;
use App\Models\User;
use App\Models\WeighIn;
use Inertia\Testing\AssertableInertia;

beforeEach(fn () => $this->travelTo('2026-03-29 12:00:00'));

/**
 * Someone on 2,000 kcal whose check-in today suggested 1,752.
 *
 * @param  array<string, mixed>  $profile
 */
function personWithSuggestion(array $profile = []): User
{
    $user = User::factory()->has(Profile::factory()->state($profile))->create();
    $today = $user->profile->today();
    WeighIn::factory()->for($user)->create(['date' => $today->subDay(), 'weight_kg' => 80]);
    $goal = Goal::factory()->for($user)->create(['started_on' => $today->subDays(21)]);
    Target::factory()->for($goal)->create([
        'effective_on' => $today->subDays(21), 'calories' => 2000, 'protein' => 150, 'carbs' => 215, 'fat' => 60,
    ]);
    CheckIn::factory()->for($goal)->suggesting()->create(['date' => $today]);

    return $user;
}

it('applies an accepted suggestion from today', function () {
    $user = personWithSuggestion();
    $checkIn = $user->activeGoal->checkIns()->sole();
    $this->travel(2)->days();

    $this->actingAs($user)->put(route('check-ins.decide', $checkIn), ['decision' => 'accepted'])
        ->assertSessionHasNoErrors()->assertRedirect();

    $target = $user->activeGoal->currentTarget()->sole();
    expect($target->effective_on->toDateString())->toBe('2026-03-31')
        ->and($target->calories)->toBe(1752)
        ->and($target->protein)->toBe(150)
        ->and($target->carbs)->toBe(153)
        ->and($target->fat)->toBe(60)
        ->and($target->source)->toBe(TargetSource::CheckIn)
        ->and($checkIn->fresh()->decision)->toBe(SuggestionDecision::Accepted)
        ->and($checkIn->fresh()->decided_at->toDateString())->toBe('2026-03-31');

    // The 14-day wait starts again from the new target.
    $this->get(route('check-in'))->assertInertia(fn (AssertableInertia $page) => $page->where('nextOn', '2026-04-14'));
});

it('leaves the target after a rejection', function () {
    $user = personWithSuggestion();
    $checkIn = $user->activeGoal->checkIns()->sole();

    $this->actingAs($user)->put(route('check-ins.decide', $checkIn), ['decision' => 'rejected'])->assertSessionHasNoErrors();

    expect($user->activeGoal->targets()->count())->toBe(1)
        ->and($checkIn->fresh()->decision)->toBe(SuggestionDecision::Rejected);
});

it('can be decided only once', function (SuggestionDecision $decided, string $again) {
    $user = personWithSuggestion();
    $checkIn = $user->activeGoal->checkIns()->sole();
    $checkIn->update(['decision' => $decided, 'decided_at' => now()]);

    $this->actingAs($user)->put(route('check-ins.decide', $checkIn), ['decision' => $again])
        ->assertSessionHasErrors('decision');

    expect($checkIn->fresh()->decision)->toBe($decided)
        ->and($user->activeGoal->targets()->count())->toBe(1);
})->with([
    'accepted twice' => [SuggestionDecision::Accepted, 'accepted'],
    'accepted after rejecting' => [SuggestionDecision::Rejected, 'accepted'],
    'rejected after accepting' => [SuggestionDecision::Accepted, 'rejected'],
    'accepted after expiring' => [SuggestionDecision::Expired, 'accepted'],
]);

it('accepts only a decision a person can make', function (mixed $decision) {
    $user = personWithSuggestion();

    $this->actingAs($user)->put(route('check-ins.decide', $user->activeGoal->checkIns()->sole()), ['decision' => $decision])
        ->assertSessionHasErrors('decision');
})->with(['expired', 'maybe', null]);

it('expires a waiting suggestion', function (Closure $change) {
    $user = personWithSuggestion(['formula' => 'female']);
    $checkIn = $user->activeGoal->checkIns()->sole();
    $this->actingAs($user);

    $change($this, $user);

    expect($checkIn->fresh()->decision)->toBe(SuggestionDecision::Expired);
})->with([
    'a new goal' => [fn ($test) => $test->post(route('goals.store'), ['type' => 'maintenance'])->assertSessionHasNoErrors()],
    'a target set by hand' => [fn ($test) => $test->post(route('targets.store'), ['protein' => 150, 'carbs' => 200, 'fat' => 60])->assertSessionHasNoErrors()],
    'tracking only' => [fn ($test) => $test->put(route('health-answer.update'), ['health_condition' => '1'])->assertSessionHasNoErrors()],
    'a target raised to a new floor' => [function ($test, User $user) {
        $user->activeGoal->targets()->update(['calories' => 1300, 'protein' => 100, 'carbs' => 113, 'fat' => 50]);
        $test->put(route('body-settings.update'), [
            'date_of_birth' => '1990-05-20', 'height_cm' => 178, 'formula' => 'male', 'activity_level' => 'light', 'timezone' => 'UTC',
        ])->assertSessionHasNoErrors();
    }],
    'the next judged check-in' => [function ($test, User $user) {
        $test->travel(14)->days();
        foreach (range(1, 14) as $daysAgo) {
            $date = $user->profile->today()->subDays($daysAgo)->toDateString();
            $user->weighIns()->updateOrCreate(['date' => $date], ['weight_kg' => 80]);
            FoodEntry::factory()->for($user)->create(['date' => $date, 'calories' => 2000, 'protein' => 150]);
        }
        $test->post(route('check-ins.store'))->assertSessionHasNoErrors();
    }],
]);

it('keeps a decision when the target or goal changes later', function () {
    $user = personWithSuggestion();
    $checkIn = $user->activeGoal->checkIns()->sole();
    $this->actingAs($user)->put(route('check-ins.decide', $checkIn), ['decision' => 'rejected']);

    $this->post(route('goals.store'), ['type' => GoalType::Maintenance->value]);

    expect($checkIn->fresh()->decision)->toBe(SuggestionDecision::Rejected);
});

it('keeps a suggestion waiting when a check-in can\'t be judged', function () {
    $user = personWithSuggestion();
    $this->travel(7)->days();

    $this->actingAs($user)->post(route('check-ins.store'));

    expect($user->activeGoal->checkIns()->sole()->decision)->toBeNull();
});

it('never applies a suggestion below the calorie floor', function () {
    // The formula changed after the check-in, so the floor is now 1,500 kcal.
    $user = personWithSuggestion(['formula' => 'male']);
    $checkIn = $user->activeGoal->checkIns()->sole();
    $checkIn->update(['calories' => 1400, 'protein' => 120, 'carbs' => 119, 'fat' => 49]);

    $this->actingAs($user)->put(route('check-ins.decide', $checkIn), ['decision' => 'accepted'])
        ->assertSessionHasErrors('decision');

    expect($user->activeGoal->targets()->count())->toBe(1)
        ->and($checkIn->fresh()->decision)->toBeNull();
});

it('returns not found for a check-in without a suggestion', function () {
    $user = personWithSuggestion();
    $keep = CheckIn::factory()->for($user->activeGoal)->create(['date' => '2026-03-20']);

    $this->actingAs($user)->put(route('check-ins.decide', $keep), ['decision' => 'accepted'])->assertNotFound();
});

it('returns not found for someone else\'s check-in', function () {
    $someoneElses = personWithSuggestion()->activeGoal->checkIns()->sole();

    $this->actingAs(personWithSuggestion())->put(route('check-ins.decide', $someoneElses), ['decision' => 'accepted'])
        ->assertNotFound();

    expect($someoneElses->fresh()->decision)->toBeNull();
});

it('dates the new target in the person\'s timezone', function (string $timezone, string $now, string $today) {
    $this->travelTo($now);
    $user = personWithSuggestion(['timezone' => $timezone]);

    $this->actingAs($user)->put(route('check-ins.decide', $user->activeGoal->checkIns()->sole()), ['decision' => 'accepted']);

    expect($user->activeGoal->currentTarget()->sole()->effective_on->toDateString())->toBe($today);
    $this->get(route('check-in'))->assertInertia(fn (AssertableInertia $page) => $page->where('latest.decidedOn', $today));
})->with([
    'ahead of UTC' => ['Pacific/Auckland', '2026-03-28 23:30:00', '2026-03-29'],
    'behind UTC' => ['America/Los_Angeles', '2026-03-29 00:30:00', '2026-03-28'],
]);
