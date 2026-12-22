<?php

use App\Coach\AskCoach;
use App\Enums\ActivityLevel;
use App\Enums\AiRequestStatus;
use App\Enums\CheckInResult;
use App\Enums\Formula;
use App\Enums\GoalType;
use App\Guidance\BodyFigures;
use App\Guidance\CheckInFigures;
use App\Guidance\CheckInRules;
use App\Guidance\Macros;
use App\Models\AiRequest;
use App\Models\CheckIn;
use App\Models\CoachMessage;
use App\Models\Exercise;
use App\Models\Goal;
use App\Models\Profile;
use App\Models\Target;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\Support\FakeClaude;
use Tests\Support\FakeClaudeStream;

beforeEach(function () {
    Http::preventStrayRequests();
    config(['ai.providers.anthropic.key' => 'test-key']);
    $this->travelTo('2026-03-10 12:00:00');
});

/** @param  array<string, mixed>  $profile */
function personWithCoach(array $profile = []): User
{
    return User::factory()->has(Profile::factory()->state(['coach_consented_at' => now(), ...$profile]))->create();
}

function ask(User $user, string $question = 'How is my week going?'): TestResponse
{
    return test()->actingAs($user)->postJson(route('coach-messages.store'), ['question' => $question]);
}

/** @return list<array<string, string>> */
function pieces(TestResponse $response): array
{
    return array_map(fn (string $line): array => json_decode($line, true), explode("\n", trim($response->assertOk()->streamedContent())));
}

function sentRequest(): Request
{
    return Http::recorded()->last()[0];
}

it('streams the answer in pieces and then saves the exchange', function () {
    Http::fake([FakeClaude::URL => FakeClaudeStream::reply(['You are ', '<b>on track</b>.'])]);
    $user = personWithCoach();

    expect(pieces(ask($user)))->toBe([
        ['type' => 'text', 'text' => 'You are '],
        ['type' => 'text', 'text' => '<b>on track</b>.'],
        ['type' => 'done'],
    ]);

    $this->get(route('coach'))->assertInertia(fn (AssertableInertia $page) => $page
        ->has('messages', 2)
        ->where('messages.0.role', 'user')
        ->where('messages.0.text', 'How is my week going?')
        ->where('messages.1.role', 'assistant')
        ->where('messages.1.text', 'You are <b>on track</b>.'));
});

it('uses the agreed model and settings, without tools', function () {
    Http::fake([FakeClaude::URL => FakeClaudeStream::reply(['Fine.'])]);

    pieces(ask(personWithCoach()));

    Http::assertSentCount(1);
    $body = sentRequest()->data();
    expect($body['model'])->toBe('claude-opus-5-6')
        ->and($body['max_tokens'])->toBe(10000)
        ->and($body['output_config']['effort'])->toBe('medium')
        ->and(array_intersect(array_keys($body), ['tools', 'temperature', 'top_p', 'top_k', 'fallbacks', 'mcp_servers']))->toBe([])
        ->and(sentRequest()->hasHeader('anthropic-beta'))->toBeFalse();
});

it('sends the goal, targets, check-in and the last 28 days of logs', function () {
    Http::fake([FakeClaude::URL => FakeClaudeStream::reply(['Fine.'])]);
    $user = personWithCoach(['date_of_birth' => '1991-07-17', 'height_cm' => 171]);
    $goal = Goal::factory()->for($user)->create(['type' => 'cut', 'started_on' => '2026-01-20', 'ended_on' => null]);
    Target::factory()->for($goal)->create(['calories' => 2015, 'protein' => 161, 'carbs' => 199, 'fat' => 64, 'effective_on' => '2026-01-20']);
    CheckIn::factory()->for($goal)->create(['date' => '2026-03-05', 'result' => CheckInResult::Keep, 'reasons' => ['Your average weight is falling by 0.7% a week.'], 'calories' => 1872, 'protein' => 160, 'carbs' => 164, 'fat' => 64, 'decision' => 'rejected']);
    $squat = Exercise::factory()->for($user)->create(['name' => 'Test Squat']);

    // 11 February is the first of the 28 days that end today.
    foreach (['2026-02-10' => 'Old', '2026-02-11' => 'First', '2026-03-10' => 'Last'] as $date => $label) {
        $user->weighIns()->create(['date' => $date, 'weight_kg' => ['Old' => 88.8, 'First' => 87.7, 'Last' => 86.6][$label]]);
        $user->foodEntries()->create(['date' => $date, 'name' => "{$label} porridge", 'calories' => 321, 'protein' => 12, 'carbs' => 50, 'fat' => 6]);
        $user->liftSets()->create(['date' => $date, 'exercise_id' => $squat->id, 'weight_kg' => ['Old' => 101, 'First' => 102, 'Last' => 103][$label], 'reps' => 5]);
        $user->measurements()->create(['date' => $date, 'waist_cm' => ['Old' => 91.1, 'First' => 92.2, 'Last' => 93.3][$label]]);
    }

    pieces(ask($user));

    expect(sentRequest()['system'])
        ->toContain('34')->toContain('171')
        ->toContain('2015')->toContain('161')
        ->toContain('falling by 0.7% a week')->toContain('1872')->toContain('rejected')
        ->toContain('87.7')->toContain('86.6')->not->toContain('88.8')
        ->toContain('First porridge')->toContain('Last porridge')->not->toContain('Old porridge')
        ->toContain('Test Squat')->toContain('102 kg')->toContain('103 kg')->not->toContain('101 kg')
        ->toContain('92.2')->toContain('93.3')->not->toContain('91.1');
});

it('never sends who the person is', function () {
    Http::fake([FakeClaude::URL => FakeClaudeStream::reply(['Fine.'])]);
    $user = personWithCoach(['date_of_birth' => '1991-07-17', 'timezone' => 'Pacific/Auckland']);
    $user->update(['name' => 'Invented Person', 'email' => 'invented.person@example.com']);

    pieces(ask($user));

    expect(sentRequest()->body())
        ->not->toContain('Invented')->not->toContain('invented.person')
        ->not->toContain('1991')->not->toContain('07-17')
        ->not->toContain('Auckland');
});

it('gives nothing away about the formula version, also not through the calorie floor', function () {
    Http::fake([FakeClaude::URL => FakeClaudeStream::reply(['Fine.'])]);

    foreach ([Formula::Male, Formula::Female] as $formula) {
        $floor = $formula->calorieFloor();
        // The real rules write the reason, so that new words for it can't leak the floor unnoticed.
        $outcome = CheckInRules::judge(new CheckInFigures(
            goal: GoalType::Cut,
            daysOnGoal: 40,
            weighInsLastWeek: 7,
            weighInsWeekBefore: 7,
            body: new BodyFigures($formula, ActivityLevel::cases()[0], 170, 35, 80),
            weeklyRate: 0.0,
            startingWeightKg: 80,
            daysOnTarget: 7,
            daysWithFood: 7,
            target: new Macros(100, (int) (($floor - 850) / 4), 50),
            fallingLifts: [],
            liftsImproved: null,
            waistChangeCm: null,
        ));
        expect($outcome->result)->toBe(CheckInResult::AtFloor)
            ->and(implode(' ', $outcome->reasons))->toContain($formula === Formula::Male ? '1,659' : '1,496');

        $user = personWithCoach(['formula' => $formula]);
        $goal = Goal::factory()->for($user)->create(['type' => 'cut', 'started_on' => '2026-01-20', 'ended_on' => null]);
        Target::factory()->for($goal)->create(['effective_on' => '2026-01-20', 'calories' => 1530, 'protein' => 120, 'carbs' => 150, 'fat' => 50]);
        CheckIn::factory()->for($goal)->create(['date' => '2026-03-05', 'result' => $outcome->result, 'reasons' => $outcome->reasons]);
        pieces(ask($user));
    }

    [$male, $female] = Http::recorded()->map(fn (array $exchange) => $exchange[0]->body())->all();
    expect($male)->toBe($female)->toContain('already at the lowest Prep Log sets');
});

it('sends the last 20 messages before the question', function () {
    Http::fake([FakeClaude::URL => FakeClaudeStream::reply(['Fine.'])]);
    $user = personWithCoach();

    foreach (range(1, 11) as $number) {
        $user->coachMessages()->create(['role' => 'user', 'text' => "Question {$number}"]);
        $user->coachMessages()->create(['role' => 'assistant', 'text' => "Answer {$number}"]);
    }

    CoachMessage::factory()->for(User::factory())->create(['text' => 'From someone else']);

    pieces(ask($user, 'Question 12'));

    $messages = sentRequest()['messages'];
    expect($messages)->toHaveCount(21)
        ->and($messages[0]['role'])->toBe('user')
        ->and(json_encode($messages[0]['content']))->toContain('Question 2"')
        ->and($messages[19]['role'])->toBe('assistant')
        ->and(json_encode($messages[20]['content']))->toContain('Question 12')
        ->and(sentRequest()->body())->not->toContain('From someone else');
});

it('tells the coach every limit', function (string $limit) {
    Http::fake([FakeClaude::URL => FakeClaudeStream::reply(['Fine.'])]);

    pieces(ask(personWithCoach()));

    expect(sentRequest()['system'])->toContain($limit);
})->with([
    'injury or illness' => 'Don\'t diagnose an injury or illness',
    'a professional' => 'tell them to see a doctor or another health professional',
    'drugs' => 'no advice on drugs',
    'dosing' => 'none on dosing',
    'eating below the floor' => 'no support for eating below the lowest target',
    'purging' => 'for purging, or',
    'dehydration' => 'for dehydration to lose weight',
    'disordered eating' => 'disordered eating, such as purging, fear of eating, or punishing themselves with exercise, respond warmly',
    'targets' => 'You can\'t change targets',
    'check-in' => 'point them to the check-in',
]);

it('saves nothing when the answer fails', function (Closure $response) {
    Http::fake([FakeClaude::URL => $response]);
    $user = personWithCoach();

    $pieces = pieces(ask($user));

    expect(end($pieces)['type'])->toBe('failed')
        ->and(end($pieces)['message'])->not->toBeEmpty()
        ->and(array_column($pieces, 'type'))->not->toContain('done')
        ->and(AiRequest::sole()->status)->toBe(AiRequestStatus::Failed);
    Http::assertSentCount(1);
    $this->assertDatabaseEmpty('coach_messages');
})->with([
    'cut off' => [fn () => FakeClaudeStream::reply(['You are'], 'max_tokens')],
    'refused' => [fn () => FakeClaudeStream::reply(['You are'], 'refusal')],
    'paused' => [fn () => FakeClaudeStream::reply(['You are'], 'pause_turn')],
    'broken off' => [fn () => FakeClaudeStream::reply(['You are'], null)],
    'error in the stream' => [fn () => FakeClaudeStream::brokenBy('overloaded_error')],
    'empty' => [fn () => FakeClaudeStream::reply([])],
    'busy, with a short wait' => [fn () => Http::response(['type' => 'error', 'error' => ['type' => 'rate_limit_error', 'message' => 'Busy']], 429, ['Retry-After' => '0'])],
    'server error' => [fn () => Http::response('Oops', 500)],
    'lost connection' => [fn () => Http::failedConnection()],
]);

it('says why there is no answer', function (string $stopReason, string $message) {
    Http::fake([FakeClaude::URL => FakeClaudeStream::reply(['You are'], $stopReason)]);

    $pieces = pieces(ask(personWithCoach()));

    expect(end($pieces)['message'])->toContain($message);
})->with([
    'refused' => ['refusal', 'can\'t answer'],
    'cut off' => ['max_tokens', 'cut off'],
]);

it('passes each piece on before the answer is complete', function () {
    Http::fake([FakeClaude::URL => FakeClaudeStream::reply(['You are ', 'on track.'])]);

    $answer = app(AskCoach::class)->handle(personWithCoach(), 'How is my week going?');

    expect($answer->current())->toBe(['type' => 'text', 'text' => 'You are '])
        ->and(AiRequest::sole()->status)->toBe(AiRequestStatus::Reserved);
});

it('records the actual cost, or keeps the worst case when it is unknown', function () {
    $user = personWithCoach();

    Http::fake([FakeClaude::URL => Http::sequence([FakeClaudeStream::reply(['Fine.']), FakeClaudeStream::reply(['You'], null)])]);
    pieces(ask($user));
    pieces(ask($user));

    [$known, $unknown] = AiRequest::orderBy('id')->get()->all();
    // 3,000 tokens at $4 and 400 at $20 per million.
    expect($known->cost_microdollars)->toBe(20_000)
        ->and($known->status)->toBe(AiRequestStatus::Completed)
        // 10,000 output tokens at $20 per million, and the input on top.
        ->and($unknown->cost_microdollars)->toBeGreaterThan(200_000);
});

it('reserves for the earlier messages as well', function () {
    Http::fake([FakeClaude::URL => FakeClaudeStream::reply(['You'], null)]);
    $user = personWithCoach();

    pieces(ask($user));
    CoachMessage::factory()->for($user)->create(['text' => str_repeat('a', 10_000)]);
    pieces(ask($user));

    [$without, $with] = AiRequest::orderBy('id')->pluck('cost_microdollars')->all();
    // 10,000 characters count as 5,000 tokens, at $4 per million.
    expect($with - $without)->toBe(20_000);
});

it('sends nothing without consent, a key or budget', function (Closure $arrange) {
    Http::fake();
    $user = personWithCoach();
    $arrange($user);

    ask($user->fresh())->assertJsonValidationErrors('question');

    Http::assertNothingSent();
    $this->assertDatabaseEmpty('coach_messages');
})->with([
    'no consent' => [fn (User $user) => $user->profile->update(['coach_consented_at' => null])],
    'no key' => [fn () => config(['ai.providers.anthropic.key' => null])],
    'monthly limit' => [fn () => AiRequest::factory()->create(['cost_microdollars' => 9_850_000])],
    'daily limit' => [fn (User $user) => AiRequest::factory()->for($user)->count(30)->create()],
]);

it('refuses empty and very long questions', function (string $question) {
    Http::fake();

    ask(personWithCoach(), $question)->assertJsonValidationErrors('question');

    Http::assertNothingSent();
})->with(['empty' => [''], '2,001 characters' => [str_repeat('a', 2001)]]);

it('refuses someone tracking only, and hides but keeps the conversation', function () {
    Http::fake();
    $user = personWithCoach(['tracking_only' => true]);
    CoachMessage::factory()->for($user)->create(['text' => 'From before']);

    ask($user)->assertForbidden();
    $this->get(route('coach'))->assertInertia(fn (AssertableInertia $page) => $page->missing('messages'))->assertDontSee('From before');

    Http::assertNothingSent();
    expect($user->coachMessages()->count())->toBe(1);
});

it('clears the whole conversation of this person only', function () {
    $user = personWithCoach();
    CoachMessage::factory()->for($user)->count(3)->create();
    $other = CoachMessage::factory()->for(personWithCoach())->create();

    $this->actingAs($user)->delete(route('coach-messages.destroy'))->assertRedirect();

    expect(CoachMessage::sole()->id)->toBe($other->id);
});

it('still shows and clears the conversation after the coach is turned off', function () {
    $user = personWithCoach(['coach_consented_at' => null]);
    CoachMessage::factory()->for($user)->create();

    $this->actingAs($user)->get(route('coach'))->assertInertia(fn (AssertableInertia $page) => $page->has('messages', 1));
    $this->delete(route('coach-messages.destroy'));

    $this->assertDatabaseEmpty('coach_messages');
});

it('shows only this person\'s conversation', function () {
    CoachMessage::factory()->for(personWithCoach())->create();

    $this->actingAs(personWithCoach())->get(route('coach'))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('messages', 0));
});
