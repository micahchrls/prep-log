<?php

use App\Enums\CoachAccess;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;

beforeEach(fn () => Http::preventStrayRequests());

it('has no API key in tests, whatever the shell exports', function () {
    // phpunit.xml sets it to empty, so no test can make a paid call.
    expect(config('ai.providers.anthropic.key'))->toBeEmpty();
});

it('says the coach isn\'t set up without an API key', function (?string $key) {
    config(['ai.providers.anthropic.key' => $key]);
    $user = User::factory()->has(Profile::factory())->create();

    $this->actingAs($user)->get(route('coach'))->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->component('coach')->where('access', 'not_set_up'));
})->with(['missing' => [null], 'empty' => ['']]);

it('stays not set up without a key even after consent', function () {
    $user = User::factory()->has(Profile::factory()->state(['coach_consented_at' => now()]))->create();

    expect(CoachAccess::for($user))->toBe(CoachAccess::NotSetUp);
});

it('is off until the person agrees', function () {
    config(['ai.providers.anthropic.key' => 'test-key']);
    $user = User::factory()->has(Profile::factory())->create();
    $this->actingAs($user);

    $this->get(route('coach'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('access', 'needs_consent')
        ->where('hasConsented', false));

    $this->post(route('coach-consent.store'))->assertRedirect(route('coach'));

    $this->get(route('coach'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('access', 'ready')
        ->where('hasConsented', true));
    expect(CoachAccess::for($user->fresh()))->toBe(CoachAccess::Ready);
});

it('can be turned off again', function () {
    config(['ai.providers.anthropic.key' => 'test-key']);
    $user = User::factory()->has(Profile::factory()->state(['coach_consented_at' => now()]))->create();

    $this->actingAs($user)->delete(route('coach-consent.destroy'))->assertRedirect(route('coach'));

    expect(CoachAccess::for($user->fresh()))->toBe(CoachAccess::NeedsConsent);
});

it('lets someone withdraw consent while the coach isn\'t set up', function () {
    $user = User::factory()->has(Profile::factory()->state(['coach_consented_at' => now()]))->create();

    $this->actingAs($user)->delete(route('coach-consent.destroy'));

    expect($user->profile->fresh()->coach_consented_at)->toBeNull();
});

it('changes only the person\'s own consent', function () {
    $someoneElse = User::factory()->has(Profile::factory())->create();

    $this->actingAs(User::factory()->has(Profile::factory())->create())->post(route('coach-consent.store'));

    expect($someoneElse->profile->fresh()->coach_consented_at)->toBeNull();
});

it('lets someone tracking only agree, because they can use drafts', function () {
    config(['ai.providers.anthropic.key' => 'test-key']);
    $user = User::factory()->has(Profile::factory()->trackingOnly())->create();

    $this->actingAs($user)->post(route('coach-consent.store'))->assertRedirect(route('coach'));

    expect(CoachAccess::for($user->fresh()))->toBe(CoachAccess::Ready);
});

it('keeps the rest of the app working without a key', function (string $screen) {
    $this->actingAs(User::factory()->has(Profile::factory())->create())->get(route($screen))->assertOk();
})->with(['dashboard', 'trends', 'lifts', 'body', 'goal', 'check-in']);

it('forgets consent with the account', function () {
    $user = User::factory()->has(Profile::factory()->state(['coach_consented_at' => now()]))->create();

    $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHasNoErrors();

    $this->assertDatabaseEmpty('profiles');
});
