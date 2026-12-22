<?php

use App\Models\Profile;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;

beforeEach(fn () => Http::preventStrayRequests());

it('tells the Today screen whether food can be typed', function (?string $key, bool $hasConsented, string $access) {
    config(['ai.providers.anthropic.key' => $key]);
    $user = User::factory()->has(Profile::factory()->state(['coach_consented_at' => $hasConsented ? now() : null]))->create();

    $this->actingAs($user)->get(route('dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('coachAccess', $access));
})->with([
    'no key' => [null, true, 'not_set_up'],
    'no consent' => ['test-key', false, 'needs_consent'],
    'ready' => ['test-key', true, 'ready'],
]);
