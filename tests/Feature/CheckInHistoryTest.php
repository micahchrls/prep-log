<?php

use App\Enums\GoalType;
use App\Models\CheckIn;
use App\Models\FoodEntry;
use App\Models\Goal;
use App\Models\Profile;
use App\Models\Target;
use App\Models\User;
use App\Models\WeighIn;
use Inertia\Testing\AssertableInertia;

beforeEach(fn () => $this->travelTo('2026-03-29 12:00:00'));

it('lists earlier check-ins of every goal, newest first, with reasons and decisions', function () {
    $user = User::factory()->has(Profile::factory())->create();
    $past = Goal::factory()->for($user)->create(['type' => GoalType::Bulk, 'started_on' => '2026-01-01', 'ended_on' => '2026-02-01']);
    $current = Goal::factory()->for($user)->create(['type' => GoalType::Cut, 'started_on' => '2026-02-01']);
    Target::factory()->for($current)->create(['effective_on' => '2026-02-01']);
    CheckIn::factory()->for($past)->create(['date' => '2026-01-20', 'reasons' => ['An old reason.']]);
    CheckIn::factory()->for($current)->suggesting()->create([
        'date' => '2026-03-10', 'decision' => 'rejected', 'decided_at' => '2026-03-11 10:00:00',
    ]);
    CheckIn::factory()->for($current)->create(['date' => '2026-03-20']);
    CheckIn::factory()->create(['date' => '2026-03-01']);

    $this->actingAs($user)->get(route('check-in'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('latest.date', '2026-03-20')
        ->has('history', 2)
        ->where('history.0.date', '2026-03-10')
        ->where('history.0.goal', 'cut')
        ->where('history.0.suggestion.calories', 1752)
        ->where('history.0.decision', 'rejected')
        ->where('history.0.decidedOn', '2026-03-11')
        ->where('history.1.goal', 'bulk')
        ->where('history.1.reasons', ['An old reason.'])
        ->where('history.1.decision', null));
});

it('shows the history without a current goal', function () {
    $user = User::factory()->has(Profile::factory())->create();
    $past = Goal::factory()->for($user)->create(['started_on' => '2026-01-01', 'ended_on' => '2026-02-01']);
    CheckIn::factory()->for($past)->create(['date' => '2026-01-20']);

    $this->actingAs($user)->get(route('check-in'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('latest', null)
        ->has('history', 1));
});

it('keeps figures and reasons when logs change', function () {
    $user = User::factory()->has(Profile::factory())->create();
    $goal = Goal::factory()->for($user)->create(['started_on' => '2026-03-01']);
    Target::factory()->for($goal)->create(['effective_on' => '2026-03-01', 'calories' => 2000, 'protein' => 150, 'carbs' => 215, 'fat' => 60]);
    foreach (range(1, 28) as $day) {
        WeighIn::factory()->for($user)->create(['date' => "2026-03-{$day}", 'weight_kg' => 80]);
        FoodEntry::factory()->for($user)->create(['date' => "2026-03-{$day}", 'calories' => 2000, 'protein' => 150]);
    }
    $this->actingAs($user)->post(route('check-ins.store'));
    $saved = $goal->checkIns()->sole();
    $this->post(route('goals.store'), ['type' => 'maintenance']);

    $user->weighIns()->update(['weight_kg' => 95]);
    $user->foodEntries()->delete();

    $this->get(route('check-in'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('history.0.reasons', $saved->reasons)
        ->where('history.0.figures.lastWeekKg', 80)
        ->where('history.0.decision', 'expired'));
});
