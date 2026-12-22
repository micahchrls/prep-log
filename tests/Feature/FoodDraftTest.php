<?php

use App\Models\AiRequest;
use App\Models\FoodEntry;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\FakeClaude;

beforeEach(function () {
    Http::preventStrayRequests();
    config(['ai.providers.anthropic.key' => 'test-key']);
});

/** @param  array<string, mixed>  $profile */
function personUsingCoach(array $profile = []): User
{
    return User::factory()->has(Profile::factory()->state(['coach_consented_at' => now(), ...$profile]))->create();
}

it('turns typed food into a draft and saves nothing', function () {
    Http::fake([FakeClaude::URL => FakeClaude::reply(['date' => null, 'lines' => [
        FakeClaude::food(),
        FakeClaude::food(['name' => 'Banana', 'calories' => 105]),
    ]])]);

    $this->actingAs(personUsingCoach())
        ->postJson(route('food-drafts.store'), ['text' => 'porridge and a banana'])
        ->assertOk()
        ->assertJsonCount(2, 'lines')
        ->assertJsonPath('lines.0', FakeClaude::food())
        ->assertJsonPath('lines.1.name', 'Banana')
        ->assertJsonPath('date', null);

    $this->assertDatabaseEmpty('food_entries');
});

it('sends only the text and today\'s date, with the agreed model and settings', function () {
    $this->travelTo('2026-03-28 23:30:00');
    Http::fake([FakeClaude::URL => FakeClaude::reply(['date' => null, 'lines' => [FakeClaude::food()]])]);
    $user = User::factory()
        ->has(Profile::factory()->state([
            'coach_consented_at' => now(),
            'date_of_birth' => '1991-07-17',
            'timezone' => 'Pacific/Auckland',
        ]))
        ->create(['name' => 'Invented Person', 'email' => 'invented.person@example.com']);

    $this->actingAs($user)->postJson(route('food-drafts.store'), ['text' => 'two eggs on toast'])->assertOk();

    Http::assertSentCount(1);
    Http::assertSent(function (Request $request) {
        $body = $request->data();

        expect($request->url())->toBe(FakeClaude::URL)
            ->and($request->hasHeader('anthropic-beta'))->toBeFalse()
            ->and($body['model'])->toBe('claude-opus-5-6')
            ->and($body['max_tokens'])->toBe(4000)
            ->and($body['output_config']['effort'])->toBe('low')
            ->and($body['output_config']['format']['type'])->toBe('json_schema')
            ->and($body)->not->toHaveKeys(['tools'])
            ->and($body)->not->toHaveKeys(['temperature'])
            ->and($body)->not->toHaveKeys(['fallbacks'])
            ->and($body['messages'])->toHaveCount(1)
            ->and($body['messages'][0]['role'])->toBe('user')
            ->and(json_encode($body['messages'][0]['content']))->toContain('two eggs on toast')
            // Already the 29th for this person.
            ->and($body['system'])->toContain('2026-03-29')
            ->and($request->body())->not->toContain('Invented')
            ->not->toContain('invented.person')
            ->not->toContain('1991')
            ->not->toContain('Auckland');

        return true;
    });
});

it('sends the same request whoever asks', function () {
    Http::fake([FakeClaude::URL => FakeClaude::reply(['date' => null, 'lines' => [FakeClaude::food()]])]);
    $someone = personUsingCoach(['height_cm' => 151, 'date_of_birth' => '1991-07-17']);
    $someone->weighIns()->create(['date' => now()->toDateString(), 'weight_kg' => 61.3]);
    $someone->foodEntries()->create([...FakeClaude::food(), 'date' => now()->toDateString()]);

    foreach ([$someone, personUsingCoach(['height_cm' => 198, 'tracking_only' => true])] as $person) {
        $this->actingAs($person)->postJson(route('food-drafts.store'), ['text' => 'porridge'])->assertOk();
    }

    [$first, $second] = Http::recorded()->map(fn (array $exchange) => $exchange[0]->body())->all();
    expect($first)->toBe($second);
});

it('gives the day the text names, if it names one', function () {
    $this->travelTo('2026-03-10 12:00:00');
    Http::fake([FakeClaude::URL => FakeClaude::reply(['date' => '2026-03-09', 'lines' => [FakeClaude::food()]])]);

    $this->actingAs(personUsingCoach())
        ->postJson(route('food-drafts.store'), ['text' => 'porridge yesterday'])
        ->assertJsonPath('date', '2026-03-09');
});

it('rounds figures to the one decimal an entry can have', function () {
    Http::fake([FakeClaude::URL => FakeClaude::reply(['date' => null, 'lines' => [FakeClaude::food(['protein' => 12.34])]])]);

    $this->actingAs(personUsingCoach())
        ->postJson(route('food-drafts.store'), ['text' => 'porridge'])
        ->assertJsonPath('lines.0.protein', 12.3);
});

it('makes no draft from a bad answer, and asks only once', function (Closure $response) {
    $this->travelTo('2026-03-10 12:00:00');
    Http::fake([FakeClaude::URL => $response]);

    $answer = $this->actingAs(personUsingCoach())
        ->postJson(route('food-drafts.store'), ['text' => 'porridge'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('text')
        ->assertJsonMissingPath('lines');

    expect($answer->json('errors.text.0'))->not->toContain('lines');
    Http::assertSentCount(1);
    $this->assertDatabaseEmpty('food_entries');
})->with([
    'cut off' => [fn () => FakeClaude::reply(['date' => null, 'lines' => [FakeClaude::food()]], 'max_tokens')],
    'refused' => [fn () => FakeClaude::reply(['date' => null, 'lines' => [FakeClaude::food()]], 'refusal')],
    'format not followed' => [fn () => FakeClaude::reply(['date' => null, 'lines' => [FakeClaude::food()]], 'schema_enforcement_failed')],
    'paused' => [fn () => FakeClaude::reply(['date' => null, 'lines' => [FakeClaude::food()]], 'pause_turn')],
    'not JSON' => [fn () => FakeClaude::reply('Here is your food!')],
    'no lines' => [fn () => FakeClaude::reply(['date' => null, 'lines' => []])],
    'negative calories' => [fn () => FakeClaude::reply(['date' => null, 'lines' => [FakeClaude::food(['calories' => -5])]])],
    'impossible calories' => [fn () => FakeClaude::reply(['date' => null, 'lines' => [FakeClaude::food(['calories' => 20001])]])],
    'nameless food' => [fn () => FakeClaude::reply(['date' => null, 'lines' => [FakeClaude::food(['name' => ''])]])],
    'one bad line among good ones' => [fn () => FakeClaude::reply(['date' => null, 'lines' => [FakeClaude::food(), FakeClaude::food(['fat' => 'some'])]])],
    'future date' => [fn () => FakeClaude::reply(['date' => '2026-03-11', 'lines' => [FakeClaude::food()]])],
    'busy, with a short wait' => [fn () => Http::response(['type' => 'error', 'error' => ['type' => 'rate_limit_error', 'message' => 'Busy']], 429, ['Retry-After' => '0'])],
    'overloaded' => [fn () => Http::response(['type' => 'error', 'error' => ['type' => 'overloaded_error', 'message' => 'Busy']], 529)],
    'server error' => [fn () => Http::response('Oops', 500)],
    'wrong key' => [fn () => Http::response(['type' => 'error', 'error' => ['type' => 'authentication_error', 'message' => 'invalid x-api-key']], 401)],
]);

it('handles a lost connection', function () {
    Http::fake([FakeClaude::URL => Http::failedConnection()]);

    $this->actingAs(personUsingCoach())
        ->postJson(route('food-drafts.store'), ['text' => 'porridge'])
        ->assertJsonValidationErrors('text');

    Http::assertSentCount(1);
});

it('sends nothing without consent', function () {
    Http::fake();
    $user = User::factory()->has(Profile::factory())->create();

    $this->actingAs($user)->postJson(route('food-drafts.store'), ['text' => 'porridge'])->assertJsonValidationErrors('text');

    Http::assertNothingSent();
    $this->assertDatabaseEmpty('ai_requests');
});

it('sends nothing without an API key', function () {
    Http::fake();
    config(['ai.providers.anthropic.key' => '']);

    $this->actingAs(personUsingCoach())->postJson(route('food-drafts.store'), ['text' => 'porridge'])->assertJsonValidationErrors('text');

    Http::assertNothingSent();
    $this->assertDatabaseEmpty('ai_requests');
});

it('refuses empty and very long text before sending', function (string $text) {
    Http::fake();

    $this->actingAs(personUsingCoach())->postJson(route('food-drafts.store'), ['text' => $text])->assertJsonValidationErrors('text');

    Http::assertNothingSent();
})->with(['empty' => [''], '2,001 characters' => [str_repeat('a', 2001)]]);

it('works for someone tracking only', function () {
    Http::fake([FakeClaude::URL => FakeClaude::reply(['date' => null, 'lines' => [FakeClaude::food()]])]);

    $this->actingAs(personUsingCoach(['tracking_only' => true]))
        ->postJson(route('food-drafts.store'), ['text' => 'porridge'])
        ->assertOk();
});

it('saves the confirmed lines as estimates on the chosen day', function () {
    $this->travelTo('2026-03-10 12:00:00');
    $user = personUsingCoach();

    $this->actingAs($user)->post(route('food-drafts.save'), [
        'date' => '2026-03-08',
        'lines' => [FakeClaude::food(['calories' => 250]), FakeClaude::food(['name' => 'Banana', 'is_estimate' => false])],
    ])->assertSessionHasNoErrors()->assertRedirect();

    $entries = $user->foodEntries()->orderBy('id')->get();
    expect($entries)->toHaveCount(2)
        ->and($entries[0]->calories)->toEqual(250)
        ->and($entries[1]->name)->toBe('Banana')
        ->and($entries->every(fn (FoodEntry $entry) => $entry->is_estimate && $entry->date->toDateString() === '2026-03-08'))->toBeTrue();
    Http::assertNothingSent();
});

it('saves none of the lines when one is wrong', function (array $wrong) {
    $this->actingAs(personUsingCoach())
        ->post(route('food-drafts.save'), ['date' => now()->toDateString(), 'lines' => [FakeClaude::food(), FakeClaude::food($wrong)]])
        ->assertSessionHasErrors('lines.1.'.array_key_first($wrong));

    $this->assertDatabaseEmpty('food_entries');
})->with([
    'no name' => [['name' => '']],
    'negative' => [['protein' => -1]],
    'two decimals' => [['fat' => 1.25]],
    'too much' => [['calories' => 20001]],
]);

it('needs at least one line to save', function () {
    $this->actingAs(personUsingCoach())
        ->post(route('food-drafts.save'), ['date' => now()->toDateString(), 'lines' => []])
        ->assertSessionHasErrors('lines');
});

it('saves up to the person\'s own today, near midnight UTC', function (string $timezone, string $now, string $today, string $tomorrow) {
    $this->travelTo($now);
    $user = personUsingCoach(['timezone' => $timezone]);
    $this->actingAs($user);

    $this->post(route('food-drafts.save'), ['date' => $tomorrow, 'lines' => [FakeClaude::food()]])->assertSessionHasErrors('date');
    $this->post(route('food-drafts.save'), ['date' => $today, 'lines' => [FakeClaude::food()]])->assertSessionHasNoErrors();

    expect($user->foodEntries()->count())->toBe(1);
})->with([
    'ahead of UTC' => ['Pacific/Auckland', '2026-03-28 23:30:00', '2026-03-29', '2026-03-30'],
    'behind UTC' => ['America/Los_Angeles', '2026-03-29 00:30:00', '2026-03-28', '2026-03-29'],
]);

it('still saves a draft after the coach is turned off', function () {
    config(['ai.providers.anthropic.key' => null]);
    $user = User::factory()->has(Profile::factory())->create();

    $this->actingAs($user)->post(route('food-drafts.save'), ['date' => now()->toDateString(), 'lines' => [FakeClaude::food()]]);

    expect($user->foodEntries()->count())->toBe(1);
});

it('keeps no text in the request record', function () {
    Http::fake([FakeClaude::URL => FakeClaude::reply(['date' => null, 'lines' => [FakeClaude::food(['name' => 'Secret stew'])]])]);

    $this->actingAs(personUsingCoach())->postJson(route('food-drafts.store'), ['text' => 'grandmother\'s stew']);

    expect(AiRequest::sole()->toJson())->not->toContain('stew');
});
