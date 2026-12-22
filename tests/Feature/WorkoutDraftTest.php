<?php

use App\Enums\AiRequestStatus;
use App\Models\AiRequest;
use App\Models\Exercise;
use App\Models\LiftSet;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use Tests\Support\FakeClaude;

beforeEach(function () {
    Http::preventStrayRequests();
    config(['ai.providers.anthropic.key' => 'test-key']);
});

/** @param  array<string, mixed>  $profile */
function lifterUsingCoach(array $profile = []): User
{
    return User::factory()->has(Profile::factory()->state(['coach_consented_at' => now(), ...$profile]))->create();
}

/**
 * A line as the coach answers it.
 *
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function workoutAnswer(array $changes = []): array
{
    return ['exercise' => 'Test Press', 'is_bodyweight' => false, 'weight' => 80, 'unit' => 'kg', 'sets' => 3, 'reps' => 5, 'rpe' => null, ...$changes];
}

/**
 * A line as the person confirms it.
 *
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function confirmedSets(array $changes = []): array
{
    return ['exercise' => 'Test Press', 'is_bodyweight' => false, 'weight_kg' => 80, 'count' => 3, 'reps' => 5, 'rpe' => null, ...$changes];
}

/** @param  list<array<string, mixed>>  $lines */
function fakeWorkout(array $lines, ?string $date = null): void
{
    Http::fake([FakeClaude::URL => FakeClaude::reply(['date' => $date, 'lines' => $lines])]);
}

it('matches known exercises, marks new ones and saves nothing', function () {
    $user = lifterUsingCoach();
    Exercise::factory()->for($user)->create(['name' => 'Test Press']);
    Exercise::factory()->for($user)->create(['name' => 'Ring Test Dip', 'is_bodyweight' => true]);
    $exercises = Exercise::count();
    fakeWorkout([
        workoutAnswer(['exercise' => 'test press', 'rpe' => 8.5]),
        // The list knows this is a bodyweight exercise, whatever the coach thinks.
        workoutAnswer(['exercise' => 'Ring Test Dip', 'weight' => 0]),
        workoutAnswer(['exercise' => 'Zercher Test Squat']),
    ]);

    $this->actingAs($user)
        ->postJson(route('workout-drafts.store'), ['text' => 'press 3x5 80 rpe 8.5, dips, zerchers'])
        ->assertOk()
        ->assertJsonPath('lines.0', ['exercise' => 'Test Press', 'is_new' => false, 'is_bodyweight' => false, 'weight_kg' => 80, 'count' => 3, 'reps' => 5, 'rpe' => 8.5])
        ->assertJsonPath('lines.1.is_bodyweight', true)
        ->assertJsonPath('lines.2.exercise', 'Zercher Test Squat')
        ->assertJsonPath('lines.2.is_new', true);

    expect(Exercise::count())->toBe($exercises);
    $this->assertDatabaseEmpty('lift_sets');
});

it('converts pounds to kg', function () {
    fakeWorkout([workoutAnswer(['weight' => 225, 'unit' => 'lb'])]);

    $this->actingAs(lifterUsingCoach())
        ->postJson(route('workout-drafts.store'), ['text' => 'press 225 lb 3x5'])
        // 225 × 0.45359237 = 102.058…
        ->assertJsonPath('lines.0.weight_kg', 102.06);
});

it('sends the text, today\'s date and the exercises this person can use', function () {
    $this->travelTo('2026-03-28 23:30:00');
    $user = lifterUsingCoach(['timezone' => 'Pacific/Auckland']);
    Exercise::factory()->for($user)->create(['name' => 'My Test Row']);
    Exercise::factory()->for(User::factory())->create(['name' => 'Private Test Curl']);
    fakeWorkout([workoutAnswer()]);

    $this->actingAs($user)->postJson(route('workout-drafts.store'), ['text' => 'press 3x5 80'])->assertOk();

    Http::assertSent(function (Request $request) use ($user) {
        expect($request['model'])->toBe('claude-opus-5-6')
            ->and($request['max_tokens'])->toBe(4000)
            ->and($request['output_config']['effort'])->toBe('low')
            ->and($request['messages'])->toHaveCount(1)
            ->and($request->body())->toContain('press 3x5 80')
            ->toContain('2026-03-29')
            ->toContain('My Test Row')
            ->not->toContain('Private Test Curl')
            ->not->toContain($user->email)
            ->not->toContain('Auckland');

        return true;
    });
});

it('sends the same request whoever asks', function () {
    $this->travelTo('2026-03-10 12:00:00');
    fakeWorkout([workoutAnswer()]);

    foreach (['1990-01-01', '1970-12-31'] as $dateOfBirth) {
        $user = lifterUsingCoach(['date_of_birth' => $dateOfBirth]);
        $user->weighIns()->create(['date' => '2026-03-09', 'weight_kg' => fake()->numberBetween(60, 120)]);
        $this->actingAs($user)->postJson(route('workout-drafts.store'), ['text' => 'press 3x5 80'])->assertOk();
    }

    [$first, $second] = Http::recorded()->map(fn (array $exchange) => $exchange[0]->body())->all();
    expect($first)->toBe($second);
});

it('sends and matches the starter exercises, and drafts for the day in the text', function () {
    $this->travelTo('2026-03-10 12:00:00');
    $starter = Exercise::query()->whereNull('user_id')->firstOrFail();
    fakeWorkout([workoutAnswer(['exercise' => strtoupper($starter->name)])], '2026-03-09');

    $this->actingAs(lifterUsingCoach())->postJson(route('workout-drafts.store'), ['text' => 'yesterday 3x5 80'])
        ->assertOk()
        ->assertJsonPath('date', '2026-03-09')
        ->assertJsonPath('lines.0.exercise', $starter->name)
        ->assertJsonPath('lines.0.is_new', false);

    Http::assertSent(fn (Request $request): bool => str_contains($request->body(), $starter->name));
});

it('makes no draft from a bad answer', function (Closure $response) {
    $this->travelTo('2026-03-10 12:00:00');
    Http::fake([FakeClaude::URL => $response]);

    $this->actingAs(lifterUsingCoach())
        ->postJson(route('workout-drafts.store'), ['text' => 'press'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('text');

    Http::assertSentCount(1);
})->with([
    'cut off' => [fn () => FakeClaude::reply(['date' => null, 'lines' => [workoutAnswer()]], 'max_tokens')],
    'refused' => [fn () => FakeClaude::reply(['date' => null, 'lines' => [workoutAnswer()]], 'refusal')],
    'no lines' => [fn () => FakeClaude::reply(['date' => null, 'lines' => []])],
    'no weight given' => [fn () => FakeClaude::reply(['date' => null, 'lines' => [workoutAnswer(['weight' => null])]])],
    'no reps given' => [fn () => FakeClaude::reply(['date' => null, 'lines' => [workoutAnswer(['reps' => null])]])],
    'no weight given for body weight' => [fn () => FakeClaude::reply(['date' => null, 'lines' => [workoutAnswer(['is_bodyweight' => true, 'weight' => null])]])],
    'nothing lifted' => [fn () => FakeClaude::reply(['date' => null, 'lines' => [workoutAnswer(['weight' => 0])]])],
    'impossible weight' => [fn () => FakeClaude::reply(['date' => null, 'lines' => [workoutAnswer(['weight' => 1001])]])],
    'too many reps' => [fn () => FakeClaude::reply(['date' => null, 'lines' => [workoutAnswer(['reps' => 101])]])],
    'too many sets' => [fn () => FakeClaude::reply(['date' => null, 'lines' => [workoutAnswer(['sets' => 21])]])],
    'wrong RPE' => [fn () => FakeClaude::reply(['date' => null, 'lines' => [workoutAnswer(['rpe' => 11])]])],
    'another unit' => [fn () => FakeClaude::reply(['date' => null, 'lines' => [workoutAnswer(['unit' => 'stone'])]])],
    'lines that aren\'t lines' => [fn () => FakeClaude::reply(['date' => null, 'lines' => ['press']])],
    'future date' => [fn () => FakeClaude::reply(['date' => '2026-03-11', 'lines' => [workoutAnswer()]])],
    'server error' => [fn () => Http::response('Oops', 500)],
]);

it('sends nothing without consent, a key or budget', function (Closure $arrange) {
    Http::fake();
    $user = lifterUsingCoach();
    $arrange($user);
    $before = AiRequest::count();

    $this->actingAs($user->fresh())->postJson(route('workout-drafts.store'), ['text' => 'press 3x5 80'])->assertJsonValidationErrors('text');

    Http::assertNothingSent();
    expect(AiRequest::count())->toBe($before);
})->with([
    'no consent' => [fn (User $user) => $user->profile->update(['coach_consented_at' => null])],
    'no key' => [fn () => config(['ai.providers.anthropic.key' => null])],
    'monthly limit' => [fn () => AiRequest::factory()->create(['cost_microdollars' => 9_950_000])],
    // Food and workout drafts share the daily limit.
    'daily limit' => [fn (User $user) => AiRequest::factory()->for($user)->count(30)->create()],
]);

it('records the cost without any text', function () {
    fakeWorkout([workoutAnswer(['exercise' => 'Secret Test Lift'])]);

    $this->actingAs(lifterUsingCoach())->postJson(route('workout-drafts.store'), ['text' => 'secret lift 3x5 80'])->assertOk();

    expect(AiRequest::sole()->status)->toBe(AiRequestStatus::Completed)
        ->and(strtolower(AiRequest::sole()->toJson()))->not->toContain('secret');
});

it('saves the sets and creates each new exercise once', function () {
    $this->travelTo('2026-03-10 12:00:00');
    $user = lifterUsingCoach();
    $known = Exercise::factory()->for($user)->create(['name' => 'Test Press']);

    $this->actingAs($user)->post(route('workout-drafts.save'), ['date' => '2026-03-08', 'lines' => [
        confirmedSets(['exercise' => ' test  press ', 'rpe' => 8.5]),
        confirmedSets(['exercise' => 'Hanging Test Raise', 'is_bodyweight' => true, 'weight_kg' => 0, 'count' => 2, 'reps' => 12]),
        confirmedSets(['exercise' => 'hanging test raise', 'is_bodyweight' => true, 'weight_kg' => 5, 'count' => 1, 'reps' => 8]),
    ]])->assertSessionHasNoErrors()->assertRedirect();

    $new = $user->exercises()->where('id', '!=', $known->id)->sole();
    expect($new->name)->toBe('Hanging Test Raise')
        ->and($new->is_bodyweight)->toBeTrue()
        ->and($user->liftSets()->count())->toBe(6)
        ->and($user->liftSets()->where('date', '2026-03-08')->count())->toBe(6)
        ->and($user->liftSets()->where('exercise_id', $known->id)->where('rpe', 8.5)->count())->toBe(3)
        ->and($user->liftSets()->where('exercise_id', $new->id)->orderBy('id')->pluck('weight_kg')->all())->toEqual([0, 0, 5]);
});

it('saves nothing when one line is wrong', function (array $wrong) {
    $user = lifterUsingCoach();
    $exercises = Exercise::count();

    $this->actingAs($user)
        ->post(route('workout-drafts.save'), ['date' => now()->toDateString(), 'lines' => [confirmedSets(), confirmedSets($wrong)]])
        ->assertSessionHasErrors('lines.1.'.array_key_first($wrong));

    $this->assertDatabaseEmpty('lift_sets');
    expect(Exercise::count())->toBe($exercises);
})->with([
    'no exercise' => [['exercise' => ' ']],
    'long name' => [['exercise' => str_repeat('a', 81)]],
    'no weight' => [['weight_kg' => 0]],
    'three decimals' => [['weight_kg' => 80.125]],
    'no reps' => [['reps' => 0]],
    'too many sets' => [['count' => 21]],
    'RPE between half steps' => [['rpe' => 8.2]],
]);

it('saves nothing when saving breaks off halfway', function () {
    $user = lifterUsingCoach();
    $exercises = Exercise::count();
    LiftSet::creating(fn (LiftSet $set) => $set->reps === 7 ? throw new RuntimeException('Broken off') : null);

    $this->actingAs($user)->post(route('workout-drafts.save'), ['date' => now()->toDateString(), 'lines' => [confirmedSets(), confirmedSets(['reps' => 7])]])
        ->assertServerError();

    $this->assertDatabaseEmpty('lift_sets');
    expect(Exercise::count())->toBe($exercises);
});

it('goes by the exercise list on what counts as body weight', function () {
    $user = lifterUsingCoach();
    Exercise::factory()->for($user)->create(['name' => 'Test Press', 'is_bodyweight' => false]);

    $this->actingAs($user)
        ->post(route('workout-drafts.save'), ['date' => now()->toDateString(), 'lines' => [confirmedSets(['is_bodyweight' => true, 'weight_kg' => 0])]])
        ->assertSessionHasErrors('lines.0.weight_kg');
});

it('treats a new exercise the same in all its lines', function () {
    $this->actingAs(lifterUsingCoach())
        ->post(route('workout-drafts.save'), ['date' => now()->toDateString(), 'lines' => [
            confirmedSets(),
            confirmedSets(['is_bodyweight' => true, 'weight_kg' => 0]),
        ]])
        ->assertSessionHasErrors('lines.1.weight_kg');
});

it('doesn\'t use another person\'s exercise', function () {
    $other = Exercise::factory()->for(User::factory())->create(['name' => 'Test Press']);
    $user = lifterUsingCoach();

    $this->actingAs($user)->post(route('workout-drafts.save'), ['date' => now()->toDateString(), 'lines' => [confirmedSets()]])->assertSessionHasNoErrors();

    expect($user->liftSets()->where('exercise_id', $other->id)->count())->toBe(0)
        ->and($user->exercises()->sole()->name)->toBe('Test Press');
});

it('saves a workout up to the person\'s own today, near midnight UTC', function (string $timezone, string $now, string $today, string $tomorrow) {
    $this->travelTo($now);
    $user = lifterUsingCoach(['timezone' => $timezone]);
    $this->actingAs($user);

    $this->post(route('workout-drafts.save'), ['date' => $tomorrow, 'lines' => [confirmedSets()]])->assertSessionHasErrors('date');
    $this->post(route('workout-drafts.save'), ['date' => $today, 'lines' => [confirmedSets()]])->assertSessionHasNoErrors();

    expect($user->liftSets()->count())->toBe(3);
})->with([
    'ahead of UTC' => ['Pacific/Auckland', '2026-03-28 23:30:00', '2026-03-29', '2026-03-30'],
    'behind UTC' => ['America/Los_Angeles', '2026-03-29 00:30:00', '2026-03-28', '2026-03-29'],
]);

it('tells the Lifts screen whether a workout can be typed', function () {
    $this->actingAs(lifterUsingCoach())->get(route('lifts'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('coachAccess', 'ready'));
});
