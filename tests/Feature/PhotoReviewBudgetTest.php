<?php

use App\Coach\AiBudget;
use App\Enums\AiRequestStatus;
use App\Enums\PhotoPose;
use App\Models\AiRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\Support\FakeClaude;
use Tests\Support\PhotoReviewer;

beforeEach(function () {
    Http::preventStrayRequests();
    Storage::fake(config('filesystems.default'));
    config(['ai.providers.anthropic.key' => 'test-key']);
    $this->travelTo('2026-03-10 12:00:00');
});

it('counts an image by Anthropic\'s rule: one token for each 28 by 28 pixels', function (int $width, int $height, int $tokens) {
    expect(AiBudget::imageTokens($width, $height))->toBe($tokens);
})->with([
    [28, 28, 1],
    [29, 28, 2],
    [1200, 1600, 43 * 58],
    'the largest stored photo' => [1600, 1600, 58 * 58],
]);

it('reserves the cost of every image before the request', function () {
    $user = PhotoReviewer::person();
    $photos = collect([PhotoPose::FrontRelaxed, PhotoPose::BackRelaxed])->map(function (PhotoPose $pose) use ($user) {
        $photo = PhotoReviewer::photo($user, pose: $pose);
        // As large as a stored photo can be.
        $photo->update(['width' => 1600, 'height' => 1600]);

        return $photo->id;
    });
    $reserved = null;
    Http::fake([FakeClaude::URL => function () use (&$reserved) {
        $reserved = AiRequest::sole()->replicate();

        return FakeClaude::reply(PhotoReviewer::answer(), usage: ['input_tokens' => 8000, 'output_tokens' => 500]);
    }]);

    $this->actingAs($user)->post(route('photo-reviews.store'), ['photo_ids' => $photos->all()])->assertSessionHasNoErrors();

    // Two images of 3,364 tokens at $4 and 6,000 tokens of answer at $20 per million, with the text on top.
    expect($reserved->status)->toBe(AiRequestStatus::Reserved)
        ->and($reserved->kind->value)->toBe('photo_review')
        ->and($reserved->cost_microdollars)->toBeGreaterThan(2 * 3364 * 4 + 6000 * 20)->toBeLessThan(170_000)
        ->and(AiRequest::sole()->status)->toBe(AiRequestStatus::Completed)
        ->and(AiRequest::sole()->cost_microdollars)->toBe(8000 * 4 + 500 * 20);
});

it('sends nothing when the budget is used up', function (Closure $spend, string $message) {
    Http::fake();
    $user = PhotoReviewer::person();
    $spend($user);

    $this->actingAs($user)
        ->post(route('photo-reviews.store'), ['photo_ids' => [PhotoReviewer::photo($user)->id]])
        ->assertSessionHasErrors('review');

    expect(session('errors')->first('review'))->toContain($message);
    Http::assertNothingSent();
})->with([
    'the month' => [fn ($user) => AiRequest::factory()->create(['cost_microdollars' => 9_900_000]), 'for this month'],
    'the day' => [fn ($user) => AiRequest::factory()->for($user)->count(30)->create(['cost_microdollars' => 1]), 'for today'],
]);

it('keeps the worst-case cost when no answer came', function () {
    Http::fake([FakeClaude::URL => Http::failedConnection()]);
    $user = PhotoReviewer::person();

    $this->actingAs($user)
        ->post(route('photo-reviews.store'), ['photo_ids' => [PhotoReviewer::photo($user)->id]])
        ->assertSessionHasErrors('review');

    expect(AiRequest::sole()->cost_microdollars)->toBeGreaterThan(120_000)
        ->and(AiRequest::sole()->status)->toBe(AiRequestStatus::Failed);
    $this->assertDatabaseEmpty('photo_reviews');
});
