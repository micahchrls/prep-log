<?php

use App\Models\Profile;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Tests\Support\FakeClaude;
use Tests\Support\FakeClaudeStream;

beforeEach(function () {
    Http::preventStrayRequests();
    config(['ai.providers.anthropic.key' => 'test-key']);
    $this->actingAs(User::factory()->has(Profile::factory()->state(['coach_consented_at' => now()]))->create());
    // What PHP allows a web request by default. It cut answers off after 30 seconds.
    set_time_limit(30);
});

afterEach(fn () => set_time_limit(0));

it('gives PHP longer than the coach may take', function () {
    Http::fake([FakeClaude::URL => FakeClaudeStream::reply(['Fine.'])]);

    $this->postJson(route('coach-messages.store'), ['question' => 'How is my week going?'])->streamedContent();

    expect((int) ini_get('max_execution_time'))->toBeGreaterThan(120);
});

it('gives PHP longer than a draft may take', function () {
    Http::fake([FakeClaude::URL => FakeClaude::reply(['date' => null, 'lines' => [FakeClaude::food()]])]);

    $this->postJson(route('food-drafts.store'), ['text' => 'two eggs'])->assertOk();

    expect((int) ini_get('max_execution_time'))->toBeGreaterThan(60);
});
