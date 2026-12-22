<?php

use App\Enums\CheckInResult;
use App\Enums\GoalType;
use App\Models\CheckIn;
use App\Models\User;
use App\Models\WeighIn;
use Database\Seeders\DatabaseSeeder;

beforeEach(fn () => $this->travelTo('2026-03-29 12:00:00'));

it('creates a verified person for each goal and one tracking only', function () {
    $this->seed(DatabaseSeeder::class);

    $demoPeople = User::query()->whereLike('email', 'demo.%@example.com')->get();
    $goals = $demoPeople->map(fn (User $user) => $user->activeGoal?->type)->filter();

    expect($demoPeople->every(fn (User $user): bool => $user->hasVerifiedEmail()))->toBeTrue()
        ->and($goals->all())->toEqualCanonicalizing(GoalType::cases());

    $trackingOnly = $demoPeople->sole(fn (User $user): bool => $user->profile->tracking_only);
    expect($trackingOnly->goals()->exists())->toBeFalse()
        ->and($trackingOnly->weighIns()->exists())->toBeTrue();
});

it('gives everyone on a goal enough history for a check-in, with different results', function () {
    $this->seed(DatabaseSeeder::class);
    $people = User::query()->whereHas('activeGoal')->get();

    foreach ($people as $person) {
        $this->actingAs($person)->post(route('check-ins.store'))->assertRedirect();
    }

    $results = CheckIn::query()->get()->pluck('result');
    expect($results)->toHaveCount($people->count())
        ->and($results)->toContain(CheckInResult::Raise, CheckInResult::Lower, CheckInResult::Keep);
});

it('can be run again without duplicates, bringing the history up to date', function () {
    $someoneElse = WeighIn::factory()->create();
    $this->seed(DatabaseSeeder::class);
    $people = User::query()->count();
    $weighIns = WeighIn::query()->count();

    $this->travel(30)->days();
    $this->seed(DatabaseSeeder::class);

    expect(User::query()->count())->toBe($people)
        ->and(WeighIn::query()->count())->toBe($weighIns)
        ->and(WeighIn::query()->max('date'))->toStartWith('2026-04-27')
        ->and($someoneElse->fresh())->not->toBeNull();
});

it('refuses to run outside a local or testing environment', function () {
    $this->app->detectEnvironment(fn (): string => 'production');

    expect(fn () => $this->app->make(DatabaseSeeder::class)->setContainer($this->app)->__invoke())
        ->toThrow(RuntimeException::class);
    $this->assertDatabaseEmpty('users');
});
