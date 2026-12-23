<?php

use App\Actions\DeletePhoto;
use App\Enums\PhotoPose;
use App\Models\AiRequest;
use App\Models\PhotoReview;
use App\Models\ProgressPhoto;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\FakeClaude;
use Tests\Support\PhotoReviewer;

beforeEach(function () {
    Http::preventStrayRequests();
    Storage::fake(config('filesystems.default'));
    config(['ai.providers.anthropic.key' => 'test-key']);
    $this->travelTo('2026-03-10 12:00:00');
});

/** @param  list<ProgressPhoto>  $photos */
function reviewPhotos(User $user, array $photos): TestResponse
{
    return test()->actingAs($user)->from(route('body', ['part' => 'photos']))
        ->post(route('photo-reviews.store'), ['photo_ids' => array_column($photos, 'id')]);
}

/** @return list<array<string, mixed>> */
function shownReviews(User $user): array
{
    return test()->actingAs($user->fresh())->get(route('body', ['part' => 'photos']))->assertOk()->inertiaProps('review.reviews');
}

it('saves and shows a review of one date', function () {
    Http::fake([FakeClaude::URL => FakeClaude::reply(PhotoReviewer::answer())]);
    $user = PhotoReviewer::person();
    $photos = [PhotoReviewer::photo($user), PhotoReviewer::photo($user, pose: PhotoPose::BackRelaxed)];

    reviewPhotos($user, $photos)->assertSessionHasNoErrors()->assertRedirect(route('body', ['part' => 'photos']));

    expect(shownReviews($user))->toBe([[
        'id' => PhotoReview::sole()->id,
        'dates' => ['2026-03-01'],
        'poses' => ['Front relaxed', 'Back relaxed'],
        'bodyFat' => ['low' => 15, 'high' => 20],
        'stronger' => ['Shoulders', 'Quads'],
        'lessDeveloped' => ['Calves'],
        'changes' => [],
        'hardToCompare' => ['The light comes from the side.'],
    ]]);
    Http::assertSentCount(1);
});

it('compares two dates in the same poses', function () {
    Http::fake([FakeClaude::URL => FakeClaude::reply(PhotoReviewer::answer(['changes' => ['The shoulders look wider.']]))]);
    $user = PhotoReviewer::person();

    // Sent newest first, and still put in order.
    reviewPhotos($user, [PhotoReviewer::photo($user, '2026-03-01'), PhotoReviewer::photo($user, '2026-01-01')])->assertSessionHasNoErrors();

    expect(shownReviews($user)[0])->toMatchArray([
        'dates' => ['2026-01-01', '2026-03-01'], 'poses' => ['Front relaxed'], 'changes' => ['The shoulders look wider.'],
    ]);
    Http::assertSent(fn ($request): bool => str_contains(json_encode($request->data()), 'Image 1: front relaxed, 2026-01-01')
        && str_contains(json_encode($request->data()), 'Image 2: front relaxed, 2026-03-01'));
});

it('sends the photos with their pose and date, and nothing else about the person', function () {
    Http::fake([FakeClaude::URL => FakeClaude::reply(PhotoReviewer::answer())]);
    $user = PhotoReviewer::person(['date_of_birth' => '1987-06-05', 'height_cm' => 183.7]);
    $user->update(['name' => 'Quentin Placeholder', 'email' => 'quentin@example.test']);
    $user->weighIns()->create(['date' => '2026-03-01', 'weight_kg' => 91.7]);
    $photo = PhotoReviewer::photo($user);

    reviewPhotos($user, [$photo])->assertSessionHasNoErrors();

    $sent = Http::recorded()->sole()[0];
    $content = collect($sent['messages'])->sole()['content'];
    $images = collect($content)->where('type', 'image');

    expect($images->sole()['source'])->toBe([
        'type' => 'base64', 'media_type' => 'image/jpeg', 'data' => base64_encode(Storage::get($photo->path)),
    ])
        ->and($sent['model'])->toBe('claude-opus-5-6')
        ->and($sent['max_tokens'])->toBe(6000)
        ->and($sent)->not->toHaveKey('tools');

    $text = str_replace($images->sole()['source']['data'], '', json_encode([$sent->data(), $sent->headers()]));
    expect($text)->toContain('Image 1: front relaxed, 2026-03-01')
        ->not->toContain('Quentin')->not->toContain('quentin')->not->toContain('1987')->not->toContain('183')
        ->not->toContain('91.7')->not->toContain($photo->id)->not->toContain('progress-photos')->not->toContain('.jpg');
});

it('tells Claude what a review must never say', function () {
    Http::fake([FakeClaude::URL => FakeClaude::reply(PhotoReviewer::answer())]);
    $user = PhotoReviewer::person();

    reviewPhotos($user, [PhotoReviewer::photo($user)]);

    expect(json_encode(Http::recorded()->sole()[0]['system']))
        ->toContain('Never judge')->toContain('diagnose')->toContain('calories')->toContain('goal')
        ->toContain('underweight')->toContain('under 18');
});

it('asks for the body fat of the later of two dates', function () {
    Http::fake([FakeClaude::URL => FakeClaude::reply(PhotoReviewer::answer())]);
    $user = PhotoReviewer::person();

    reviewPhotos($user, [PhotoReviewer::photo($user)]);

    expect(json_encode(Http::recorded()->sole()[0]['system']))->toContain('For two dates, describe the later one');
});

it('sends nothing by opening the screen, without consent, without a key, or while tracking only', function (array $profile, ?string $key, ?int $status) {
    config(['ai.providers.anthropic.key' => $key]);
    Http::fake();
    $user = PhotoReviewer::person($profile);
    $photo = PhotoReviewer::photo($user);
    $this->actingAs($user)->get(route('body', ['part' => 'photos']))->assertOk();

    if ($status !== null) {
        reviewPhotos($user, [$photo])->assertStatus($status);
    } else {
        reviewPhotos($user, [$photo])->assertSessionHasErrors('review');
    }

    Http::assertNothingSent();
    $this->assertDatabaseEmpty('ai_requests');
    $this->assertDatabaseEmpty('photo_reviews');
})->with([
    'no consent' => [['photo_review_consented_at' => null], 'test-key', null],
    'only the coach\'s consent' => [['photo_review_consented_at' => null, 'coach_consented_at' => '2026-01-01'], 'test-key', null],
    'no key' => [[], '', null],
    'tracking only' => [['tracking_only' => true], 'test-key', 403],
]);

it('refuses a choice of photos that can\'t be reviewed', function (Closure $choose) {
    Http::fake();
    $user = PhotoReviewer::person();

    $this->actingAs($user)->post(route('photo-reviews.store'), ['photo_ids' => $choose($user)])->assertSessionHasErrors();

    Http::assertNothingSent();
    $this->assertDatabaseEmpty('ai_requests');
})->with([
    'none' => [fn () => []],
    'text' => [fn () => 'all'],
    'an id that isn\'t one' => [fn () => ['1']],
    'a list as an id' => [fn () => [['x']]],
    'one that doesn\'t exist' => [fn () => [(string) Str::uuid()]],
    'someone else\'s' => [fn () => [PhotoReviewer::photo(PhotoReviewer::person())->id]],
    'own and someone else\'s' => [fn (User $user) => [PhotoReviewer::photo($user)->id, PhotoReviewer::photo(PhotoReviewer::person())->id]],
    'the same twice' => [fn (User $user) => array_fill(0, 2, PhotoReviewer::photo($user)->id)],
    'seven' => [fn (User $user) => array_map(
        fn (PhotoPose $pose) => PhotoReviewer::photo($user, pose: $pose)->id, array_slice(PhotoPose::cases(), 0, 7),
    )],
    'three dates' => [fn (User $user) => array_map(
        fn (string $date) => PhotoReviewer::photo($user, $date)->id, ['2026-01-01', '2026-02-01', '2026-03-01'],
    )],
    'two dates in different poses' => [fn (User $user) => [
        PhotoReviewer::photo($user, '2026-01-01')->id, PhotoReviewer::photo($user, '2026-03-01', PhotoPose::BackRelaxed)->id,
    ]],
]);

it('gives one kind message and saves nothing when a review isn\'t suitable', function (Closure $reply) {
    Http::fake([FakeClaude::URL => $reply()]);
    $user = PhotoReviewer::person();

    reviewPhotos($user, [PhotoReviewer::photo($user)])->assertSessionHasErrors('note')->assertSessionDoesntHaveErrors('review');

    expect(session('errors')->first('note'))->toContain('doctor')->not->toContain('%')->not->toContain('underweight');
    $this->assertDatabaseEmpty('photo_reviews');
})->with([
    'Claude says so' => [fn () => FakeClaude::reply(PhotoReviewer::answer(['can_review' => false]))],
    'without the rest' => [fn () => FakeClaude::reply(['can_review' => false])],
    'Claude refuses' => [fn () => FakeClaude::reply('', 'refusal')],
]);

it('saves no answer that is incomplete or can\'t be right', function (Closure $reply) {
    Http::fake([FakeClaude::URL => $reply()]);
    $user = PhotoReviewer::person();

    reviewPhotos($user, [PhotoReviewer::photo($user)])->assertSessionHasErrors('review');

    $this->assertDatabaseEmpty('photo_reviews');
    Http::assertSentCount(1);
})->with([
    'cut off' => [fn () => FakeClaude::reply(PhotoReviewer::answer(), 'max_tokens')],
    'busy' => [fn () => Http::response(['type' => 'error', 'error' => ['type' => 'overloaded_error', 'message' => 'Overloaded']], 529)],
    'too narrow a range' => [fn () => FakeClaude::reply(PhotoReviewer::answer(['body_fat_low' => 18]))],
    'the wrong way round' => [fn () => FakeClaude::reply(PhotoReviewer::answer(['body_fat_low' => 30]))],
    'below what is possible' => [fn () => FakeClaude::reply(PhotoReviewer::answer(['body_fat_low' => 1]))],
    'above what is possible' => [fn () => FakeClaude::reply(PhotoReviewer::answer(['body_fat_high' => 80]))],
    'no range' => [fn () => FakeClaude::reply(PhotoReviewer::answer(['body_fat_low' => null]))],
    'an unknown muscle group' => [fn () => FakeClaude::reply(PhotoReviewer::answer(['stronger' => ['neck']]))],
    'an empty muscle group' => [fn () => FakeClaude::reply(PhotoReviewer::answer(['stronger' => ['']]))],
    'a list for a muscle group' => [fn () => FakeClaude::reply(PhotoReviewer::answer(['stronger' => [['quads']]]))],
    'a group both strong and less developed' => [fn () => FakeClaude::reply(PhotoReviewer::answer(['less_developed' => ['quads']]))],
    'a very long text' => [fn () => FakeClaude::reply(PhotoReviewer::answer(['hard_to_compare' => [str_repeat('a', 301)]]))],
    'missing parts' => [fn () => FakeClaude::reply(['can_review' => true, 'body_fat_low' => 15, 'body_fat_high' => 20])],
]);

it('needs changes between two dates, and drops them for one', function () {
    $user = PhotoReviewer::person();
    $old = PhotoReviewer::photo($user, '2026-01-01');
    $new = PhotoReviewer::photo($user);

    Http::fake([FakeClaude::URL => Http::sequence([
        FakeClaude::reply(PhotoReviewer::answer(['changes' => []])),
        FakeClaude::reply(PhotoReviewer::answer(['changes' => ['Something changed.']])),
    ])]);

    reviewPhotos($user, [$old, $new])->assertSessionHasErrors('review');
    reviewPhotos($user, [$new])->assertSessionHasNoErrors();

    expect(PhotoReview::sole()->result['changes'])->toBe([]);
});

it('deletes the reviews that used a photo with it, and keeps the others', function () {
    Http::fake([FakeClaude::URL => FakeClaude::reply(PhotoReviewer::answer())]);
    $user = PhotoReviewer::person();
    $front = PhotoReviewer::photo($user);
    $back = PhotoReviewer::photo($user, pose: PhotoPose::BackRelaxed);
    reviewPhotos($user, [$front, $back]);
    reviewPhotos($user, [$back]);
    $this->assertDatabaseCount('photo_reviews', 2);

    $this->delete(route('photos.destroy', $front->id));

    expect(PhotoReview::sole()->photos->modelKeys())->toBe([$back->id]);
});

it('keeps reviews when a photo\'s file can\'t be deleted', function () {
    Http::fake([FakeClaude::URL => FakeClaude::reply(PhotoReviewer::answer())]);
    $user = PhotoReviewer::person();
    $photo = PhotoReviewer::photo($user);
    reviewPhotos($user, [$photo]);
    $disk = Mockery::mock(FilesystemAdapter::class);
    $disk->shouldReceive('delete')->andReturnFalse();
    Storage::set(config('filesystems.default'), $disk);

    $this->delete(route('photos.destroy', $photo->id));

    $this->assertModelExists($photo);
    $this->assertDatabaseCount('photo_reviews', 1);
});

it('saves nothing when a photo is deleted, or tracking only starts, during the review', function (Closure $meanwhile) {
    $user = PhotoReviewer::person();
    $photo = PhotoReviewer::photo($user);
    Http::fake([FakeClaude::URL => function () use ($meanwhile, $user, $photo) {
        $meanwhile($user, $photo);

        return FakeClaude::reply(PhotoReviewer::answer());
    }]);

    reviewPhotos($user, [$photo])->assertSessionHasErrors('review');

    $this->assertDatabaseEmpty('photo_reviews');
})->with([
    'photo deleted' => [fn (User $user, ProgressPhoto $photo) => app(DeletePhoto::class)->handle(User::findOrFail($user->id), $photo->id)],
    'tracking only' => [fn (User $user) => User::findOrFail($user->id)->profile->update(['tracking_only' => true])],
]);

it('sends nothing when a photo\'s file is gone', function () {
    Http::fake();
    $user = PhotoReviewer::person();
    $photo = PhotoReviewer::photo($user);
    Storage::delete($photo->path);

    reviewPhotos($user, [$photo])->assertSessionHasErrors('review');

    Http::assertNothingSent();
    $this->assertDatabaseEmpty('ai_requests');
});

it('lets only its owner see and delete a review', function () {
    Http::fake([FakeClaude::URL => FakeClaude::reply(PhotoReviewer::answer())]);
    $user = PhotoReviewer::person();
    reviewPhotos($user, [PhotoReviewer::photo($user)]);
    $review = PhotoReview::sole();
    $other = PhotoReviewer::person();

    expect(shownReviews($other))->toBe([]);
    $this->delete(route('photo-reviews.destroy', $review->id))->assertNotFound();
    $this->assertModelExists($review);

    $this->actingAs($user)->delete(route('photo-reviews.destroy', $review->id))->assertRedirect();
    $this->assertModelMissing($review);
    // The photo itself stays.
    $this->assertDatabaseCount('progress_photos', 1);
});

it('hides saved reviews from someone who now only tracks', function () {
    Http::fake([FakeClaude::URL => FakeClaude::reply(PhotoReviewer::answer())]);
    $user = PhotoReviewer::person();
    reviewPhotos($user, [PhotoReviewer::photo($user)]);
    $user->profile->update(['tracking_only' => true]);

    $props = $this->actingAs($user->fresh())->get(route('body', ['part' => 'photos']))->assertOk()->inertiaProps();

    expect($props)->not->toHaveKey('review')->and(json_encode($props))->not->toContain('bodyFat');
});

it('never reaches the coach or a target', function () {
    Http::fake([FakeClaude::URL => FakeClaude::reply(PhotoReviewer::answer(['hard_to_compare' => ['A telling remark.']]))]);
    $user = PhotoReviewer::person(['coach_consented_at' => now()]);
    $user->weighIns()->create(['date' => '2026-03-10', 'weight_kg' => 80]);
    $before = $this->actingAs($user)->get(route('goal'))->inertiaProps('options');
    reviewPhotos($user, [PhotoReviewer::photo($user)])->assertSessionHasNoErrors();

    expect($this->actingAs($user->fresh())->get(route('goal'))->inertiaProps('options'))->toBe($before);
    $this->assertDatabaseEmpty('targets');

    // The coach's own question holds nothing of it either.
    Http::fake([FakeClaude::URL => Http::response('Oops', 500)]);
    $this->postJson(route('coach-messages.store'), ['question' => 'How am I doing?'])->streamedContent();
    expect(json_encode(Http::recorded()->last()[0]->data()))->not->toContain('telling remark')->not->toContain('body_fat')
        ->and(AiRequest::query()->count())->toBe(2);
});

it('gives PHP longer than a review may take', function () {
    Http::fake([FakeClaude::URL => FakeClaude::reply(PhotoReviewer::answer())]);
    $user = PhotoReviewer::person();
    $photo = PhotoReviewer::photo($user);
    set_time_limit(30);

    reviewPhotos($user, [$photo]);

    expect((int) ini_get('max_execution_time'))->toBeGreaterThan(120);
    set_time_limit(0);
});
