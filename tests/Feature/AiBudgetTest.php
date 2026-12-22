<?php

use App\Enums\AiRequestStatus;
use App\Models\AiRequest;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Support\FakeClaude;

beforeEach(function () {
    Http::preventStrayRequests();
    config(['ai.providers.anthropic.key' => 'test-key']);
    $this->travelTo('2026-03-10 12:00:00');
});

function personWithBudget(string $timezone = 'UTC'): User
{
    return User::factory()->has(Profile::factory()->state(['coach_consented_at' => now(), 'timezone' => $timezone]))->create();
}

function goodDraft(): mixed
{
    return FakeClaude::reply(['date' => null, 'lines' => [FakeClaude::food()]]);
}

it('records the actual cost once the answer is in', function () {
    Http::fake([FakeClaude::URL => goodDraft()]);
    $user = personWithBudget();

    $this->actingAs($user)->postJson(route('food-drafts.store'), ['text' => 'porridge'])->assertOk();

    $request = AiRequest::sole();
    expect($request->user_id)->toBe($user->id)
        ->and($request->model)->toBe('claude-opus-5-6')
        ->and($request->input_tokens)->toBe(1000)
        ->and($request->output_tokens)->toBe(200)
        // 1,000 tokens at $4 and 200 at $20 per million: $0.008.
        ->and($request->cost_microdollars)->toBe(8000)
        ->and($request->status)->toBe(AiRequestStatus::Completed);
});

it('counts the actual cost of an answer that can\'t be used', function () {
    Http::fake([FakeClaude::URL => FakeClaude::reply('', 'refusal', ['input_tokens' => 1000, 'output_tokens' => 5])]);

    $this->actingAs(personWithBudget())->postJson(route('food-drafts.store'), ['text' => 'porridge']);

    expect(AiRequest::sole()->cost_microdollars)->toBe(4100)
        ->and(AiRequest::sole()->status)->toBe(AiRequestStatus::Failed);
});

it('keeps the worst-case cost when the usage is unknown', function (Closure $response) {
    Http::fake([FakeClaude::URL => $response]);

    $this->actingAs(personWithBudget())->postJson(route('food-drafts.store'), ['text' => 'porridge']);

    // 4,000 output tokens at $20 per million are $0.08, and the input comes on top.
    expect(AiRequest::sole()->cost_microdollars)->toBeGreaterThan(80_000)->toBeLessThan(100_000)
        ->and(AiRequest::sole()->input_tokens)->toBeNull();
})->with([
    'lost connection' => [fn () => Http::failedConnection()],
    'server error' => [fn () => Http::response('Oops', 500)],
    'answer without usage' => [fn () => FakeClaude::reply(['date' => null, 'lines' => [FakeClaude::food()]], usage: null)],
]);

it('reserves for everything that is sent, not only the text', function () {
    Http::fake([FakeClaude::URL => Http::response('Oops', 500)]);

    $this->actingAs(personWithBudget())->postJson(route('food-drafts.store'), ['text' => 'a']);

    $sent = Http::recorded()->sole()[0];
    $characters = mb_strlen($sent['system']) + mb_strlen(json_encode($sent['output_config']['format']['schema']));
    // The package reworks the output format a little, so this allows 10%.
    expect(AiRequest::sole()->cost_microdollars)->toBeGreaterThanOrEqual((int) (80_000 + 0.9 * $characters / 2 * 4));
});

it('reserves more for a longer text', function () {
    Http::fake([FakeClaude::URL => Http::response('Oops', 500)]);
    $this->actingAs(personWithBudget());

    $this->postJson(route('food-drafts.store'), ['text' => 'a']);
    $this->postJson(route('food-drafts.store'), ['text' => str_repeat('a', 2000)]);

    [$short, $long] = AiRequest::orderBy('id')->pluck('cost_microdollars')->all();
    // One token per two characters: 1,999 more characters are about 1,000 more tokens at $4 per million.
    expect($long - $short)->toBeGreaterThanOrEqual(3996)->toBeLessThanOrEqual(4004);
});

it('refuses the 31st request of a day before sending it', function () {
    Http::fake([FakeClaude::URL => goodDraft()]);
    $user = personWithBudget();
    AiRequest::factory()->for($user)->count(29)->create();
    $this->actingAs($user);

    $this->postJson(route('food-drafts.store'), ['text' => 'porridge'])->assertOk();
    $refusal = $this->postJson(route('food-drafts.store'), ['text' => 'porridge'])->assertJsonValidationErrors('text');

    expect($refusal->json('errors.text.0'))->toContain('30')->toContain('midnight');
    Http::assertSentCount(1);
    expect(AiRequest::count())->toBe(30);
});

it('counts days in the person\'s timezone', function (string $timezone, string $now, string $lastRequest, bool $allowed) {
    $this->travelTo($now);
    Http::fake([FakeClaude::URL => goodDraft()]);
    $user = personWithBudget($timezone);
    AiRequest::factory()->for($user)->count(30)->create(['created_at' => $lastRequest]);

    $this->actingAs($user)->postJson(route('food-drafts.store'), ['text' => 'porridge'])->assertStatus($allowed ? 200 : 422);
})->with([
    // Midnight in Auckland was 11:00 UTC.
    'before their midnight' => ['Pacific/Auckland', '2026-03-28 11:30:00', '2026-03-28 10:59:59', true],
    'after their midnight' => ['Pacific/Auckland', '2026-03-29 00:30:00', '2026-03-28 11:00:00', false],
    // Midnight in Los Angeles was 07:00 UTC.
    'same day there, another in UTC' => ['America/Los_Angeles', '2026-03-29 00:30:00', '2026-03-28 07:00:00', false],
]);

it('counts each person\'s requests apart', function () {
    Http::fake([FakeClaude::URL => goodDraft()]);
    AiRequest::factory()->for(personWithBudget())->count(30)->create();

    $this->actingAs(personWithBudget())->postJson(route('food-drafts.store'), ['text' => 'porridge'])->assertOk();
});

it('refuses everyone once a request could pass $10 this month', function () {
    Http::fake([FakeClaude::URL => goodDraft()]);
    AiRequest::factory()->for(personWithBudget())->create(['cost_microdollars' => 9_950_000, 'created_at' => '2026-03-01 00:00:00']);

    $refusal = $this->actingAs(personWithBudget())
        ->postJson(route('food-drafts.store'), ['text' => 'porridge'])
        ->assertJsonValidationErrors('text');

    expect($refusal->json('errors.text.0'))->toContain('$10')->toContain('1 April');
    Http::assertNothingSent();
    expect(AiRequest::count())->toBe(1);
});

it('starts the month again on the 1st in UTC, in any timezone', function (string $now, bool $allowed) {
    $this->travelTo($now);
    Http::fake([FakeClaude::URL => goodDraft()]);
    AiRequest::factory()->for(personWithBudget())->create(['cost_microdollars' => 10_000_000, 'created_at' => '2026-03-31 20:00:00']);

    $this->actingAs(personWithBudget('Pacific/Auckland'))
        ->postJson(route('food-drafts.store'), ['text' => 'porridge'])
        ->assertStatus($allowed ? 200 : 422);
})->with([
    'still March in UTC' => ['2026-03-31 23:30:00', false],
    'April in UTC' => ['2026-04-01 00:00:00', true],
]);

it('counts spending by people who left', function () {
    Http::fake();
    AiRequest::factory()->create(['user_id' => null, 'cost_microdollars' => 9_950_000]);

    $this->actingAs(personWithBudget())->postJson(route('food-drafts.store'), ['text' => 'porridge'])->assertUnprocessable();

    Http::assertNothingSent();
});

it('counts a request that is still being answered', function () {
    // Room for one worst-case request, not two.
    AiRequest::factory()->for(personWithBudget())->create(['cost_microdollars' => 9_880_000]);
    [$first, $second] = [personWithBudget(), personWithBudget()];
    $duringTheFirst = null;

    Http::fake(function () use ($second, &$duringTheFirst) {
        $duringTheFirst ??= $this->actingAs($second)->postJson(route('food-drafts.store'), ['text' => 'porridge']);

        return goodDraft();
    });

    $this->actingAs($first)->postJson(route('food-drafts.store'), ['text' => 'porridge'])->assertOk();

    $duringTheFirst->assertUnprocessable();
    Http::assertSentCount(1);
});

it('sends nothing when it can\'t check the limits', function () {
    Http::fake();
    $this->actingAs(personWithBudget());
    Cache::lock('ai-budget', 60)->get();
    config(['coach.lock_wait_seconds' => 0]);

    $this->postJson(route('food-drafts.store'), ['text' => 'porridge'])->assertJsonValidationErrors('text');

    Http::assertNothingSent();
    $this->assertDatabaseEmpty('ai_requests');
});

it('keeps the cost but not the person after an account is deleted', function () {
    $user = personWithBudget();
    AiRequest::factory()->for($user)->create(['cost_microdollars' => 8000]);

    $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHasNoErrors();

    expect(AiRequest::sole()->user_id)->toBeNull()
        ->and(AiRequest::sole()->cost_microdollars)->toBe(8000);
});
