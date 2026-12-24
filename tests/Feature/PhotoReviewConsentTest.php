<?php

use App\Enums\CoachAccess;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\Support\PhotoReviewer;

beforeEach(function () {
    Http::preventStrayRequests();
    Storage::fake(config('filesystems.default'));
    config(['ai.providers.anthropic.key' => 'test-key']);
});

it('is off until the person agrees, and can be turned off again', function () {
    $user = User::factory()->has(Profile::factory())->create();
    $access = fn () => $this->actingAs($user->fresh())->get(route('body', ['part' => 'photos']))->inertiaProps('review');

    expect($access())->toMatchArray(['access' => 'needs_consent', 'hasConsented' => false]);

    $this->post(route('photo-review-consent.store'))->assertRedirect(route('body', ['part' => 'photos']));
    expect($access())->toMatchArray(['access' => 'ready', 'hasConsented' => true]);

    $this->delete(route('photo-review-consent.destroy'))->assertRedirect(route('body', ['part' => 'photos']));
    expect($access())->toMatchArray(['access' => 'needs_consent', 'hasConsented' => false]);
});

it('is separate from the coach\'s consent', function () {
    $coachOnly = User::factory()->has(Profile::factory()->state(['coach_consented_at' => now()]))->create();
    $photosOnly = PhotoReviewer::person();

    expect(CoachAccess::for($coachOnly))->toBe(CoachAccess::Ready)
        ->and(CoachAccess::forPhotoReview($coachOnly))->toBe(CoachAccess::NeedsConsent)
        ->and(CoachAccess::for($photosOnly))->toBe(CoachAccess::NeedsConsent)
        ->and(CoachAccess::forPhotoReview($photosOnly))->toBe(CoachAccess::Ready);

    // Turning one off leaves the other on.
    $both = PhotoReviewer::person(['coach_consented_at' => now()]);
    $this->actingAs($both)->delete(route('photo-review-consent.destroy'));
    expect(CoachAccess::for($both->fresh()))->toBe(CoachAccess::Ready)
        ->and(CoachAccess::forPhotoReview($both->fresh()))->toBe(CoachAccess::NeedsConsent);
});

it('isn\'t set up without an API key, and can still be turned off', function () {
    config(['ai.providers.anthropic.key' => '']);
    $user = PhotoReviewer::person();

    expect($this->actingAs($user)->get(route('body', ['part' => 'photos']))->inertiaProps('review.access'))->toBe('not_set_up');

    $this->delete(route('photo-review-consent.destroy'));
    expect($user->profile->fresh()->photo_review_consented_at)->toBeNull();
});

it('refuses the consent of someone tracking only, and shows nothing about reviews', function () {
    $user = User::factory()->has(Profile::factory()->state(['tracking_only' => true]))->create();

    $this->actingAs($user)->post(route('photo-review-consent.store'))->assertForbidden();

    expect($user->profile->fresh()->photo_review_consented_at)->toBeNull()
        ->and($this->get(route('body', ['part' => 'photos']))->assertOk()->inertiaProps())->not->toHaveKey('review');
});

it('changes only the person\'s own consent', function () {
    $someoneElse = User::factory()->has(Profile::factory())->create();

    $this->actingAs(User::factory()->has(Profile::factory())->create())->post(route('photo-review-consent.store'));

    expect($someoneElse->profile->fresh()->photo_review_consented_at)->toBeNull();
});
