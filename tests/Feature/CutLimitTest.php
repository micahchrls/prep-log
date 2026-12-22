<?php

use App\Enums\ActivityLevel;
use App\Enums\CheckInResult;
use App\Enums\Formula;
use App\Enums\GoalType;
use App\Guidance\BodyFigures;
use App\Guidance\CheckInFigures;
use App\Guidance\CheckInRules;
use App\Guidance\Macros;
use App\Models\CheckIn;
use App\Models\FoodEntry;
use App\Models\Goal;
use App\Models\Profile;
use App\Models\Target;
use App\Models\User;
use App\Models\WeighIn;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use Tests\Support\FakeClaude;
use Tests\Support\FakeClaudeStream;

beforeEach(function () {
    Http::preventStrayRequests();
    $this->travelTo('2026-03-10 12:00:00');
});

/**
 * Someone who weighed the same and ate the same on each of the last 14 days.
 *
 * @param  array<string, mixed>  $profile
 */
function steadyEater(float $kg, int $calories, array $profile = []): User
{
    $user = User::factory()->has(Profile::factory()->state($profile))->create();

    foreach (range(1, 14) as $daysAgo) {
        $date = $user->profile->today()->subDays($daysAgo);
        WeighIn::factory()->for($user)->create(['date' => $date, 'weight_kg' => $kg]);
        FoodEntry::factory()->for($user)->create(['date' => $date, 'calories' => $calories, 'protein' => 120]);
    }

    return $user;
}

/** Start a cut three weeks ago, with a target set to the given grams since. */
function onCut(User $user, Macros $macros): Goal
{
    $goal = Goal::factory()->for($user)->create(['type' => GoalType::Cut, 'started_on' => '2026-02-17', 'starting_weight_kg' => 80]);
    Target::factory()->for($goal)->create([
        'effective_on' => '2026-02-17',
        'calories' => $macros->calories(), 'protein' => $macros->protein, 'carbs' => $macros->carbs, 'fat' => $macros->fat,
        'workings' => ['formulaCalories' => (int) $user->profile->bodyFigures(80)->maintenanceCalories()],
    ]);

    return $goal;
}

/** Everything sent to Anthropic when this person asks a question. */
function sentToCoach(User $user): string
{
    test()->actingAs($user)->postJson(route('coach-messages.store'), ['question' => 'Why?'])->assertOk()->streamedContent();

    return Http::recorded()->last()[0]->body();
}

it('raises a cut from very low logs to the limit and explains it', function () {
    $user = steadyEater(62, 1000, ['formula' => 'female', 'height_cm' => 165, 'date_of_birth' => '1995-06-15']);

    $this->actingAs($user)->post(route('goals.store'), ['type' => 'cut'])->assertSessionHasNoErrors();

    expect($user->activeGoal()->sole()->currentTarget?->calories)->toBeBetween(1502, 1505);
    $this->get(route('goal'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('goal.target.workings.raisedToCutLimit', true)
        ->where('goal.target.workings.cutLimit', 1502));
});

it('never lowers or changes a target below the limit in a check-in', function () {
    // The limit for this person is 1,952 kcal, and the calorie floor 1,500.
    $user = steadyEater(80, 1700);
    $goal = onCut($user, new Macros(120, 188, 52));

    $this->actingAs($user)->post(route('check-ins.store'))->assertSessionHasNoErrors();

    $checkIn = $goal->checkIns()->sole();
    expect($checkIn->result)->toBe(CheckInResult::AtFloor)
        ->and($checkIn->suggestion())->toBeNull()
        ->and($goal->targets()->sole()->calories)->toBe(1700);
});

it('still lets a cut be set by hand down to the calorie floor', function () {
    $user = steadyEater(80, 2000);
    $goal = onCut($user, new Macros(150, 215, 60));

    $this->actingAs($user)->post(route('targets.store'), ['protein' => 120, 'carbs' => 138, 'fat' => 52])->assertSessionHasNoErrors();

    expect($goal->currentTarget()->sole()->calories)->toBe(1500);
});

it('sends the coach the same for both formula versions after a check-in at the limit', function () {
    config(['ai.providers.anthropic.key' => 'test-key']);
    Http::fake([FakeClaude::URL => FakeClaudeStream::reply(['Fine.'])]);

    // The limit is 1,659 kcal by the male formula and 1,496 by the female one. Both people are on 1,500.
    [$male, $female] = array_map(function (Formula $formula): string {
        $user = steadyEater(80, 1500, [
            'formula' => $formula, 'height_cm' => 170, 'activity_level' => ActivityLevel::Sitting, 'coach_consented_at' => now(),
        ]);
        $goal = onCut($user, new Macros(120, 138, 52));
        $this->actingAs($user)->post(route('check-ins.store'))->assertSessionHasNoErrors();
        expect($goal->checkIns()->sole()->result)->toBe(CheckInResult::AtFloor)
            ->and(implode(' ', $goal->checkIns()->sole()->reasons))->toContain($formula === Formula::Male ? '1,659' : '1,496');

        return sentToCoach($user);
    }, [Formula::Male, Formula::Female]);

    expect($male)->toBe($female)
        ->toContain('at_floor')->toContain('already at the lowest Prep Log sets')
        ->not->toContain('30%')->not->toContain('70%');
});

it('doesn\'t tell the coach whether the calorie floor or the limit decided', function () {
    config(['ai.providers.anthropic.key' => 'test-key']);
    Http::fake([FakeClaude::URL => FakeClaudeStream::reply(['Fine.'])]);

    // At 60 kg the floor decides for the male formula, 1,500 kcal, and the limit for the female one, 1,300 kcal.
    [$male, $female] = array_map(function (Formula $formula): string {
        $lowest = $formula === Formula::Male ? 1500 : 1300;
        $outcome = CheckInRules::judge(new CheckInFigures(
            goal: GoalType::Cut,
            daysOnGoal: 21,
            weighInsLastWeek: 7,
            weighInsWeekBefore: 7,
            body: new BodyFigures($formula, ActivityLevel::Sitting, 170, 35, 60),
            weeklyRate: 0.0,
            startingWeightKg: 60,
            daysOnTarget: 7,
            daysWithFood: 7,
            target: new Macros(100, ($lowest - 850) / 4 | 0, 50),
        ));
        expect($outcome->result)->toBe(CheckInResult::AtFloor)
            ->and(implode(' ', $outcome->reasons))->toContain(number_format($lowest));

        $user = steadyEater(60, 1500, ['formula' => $formula, 'height_cm' => 170, 'coach_consented_at' => now()]);
        CheckIn::factory()->for(onCut($user, new Macros(120, 138, 52)))->create(['result' => $outcome->result, 'reasons' => $outcome->reasons]);

        return sentToCoach($user);
    }, [Formula::Male, Formula::Female]);

    expect($male)->toBe($female)->toContain('already at the lowest Prep Log sets');
});
