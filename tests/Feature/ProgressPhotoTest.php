<?php

use App\Actions\AddPhoto;
use App\Enums\PhotoPose;
use App\Models\Profile;
use App\Models\ProgressPhoto;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Support\PlaceholderPhoto;

beforeEach(function () {
    $this->travelTo('2026-03-10 12:00:00');
    Storage::fake(config('filesystems.default'));
});

/** @param  array<string, mixed>  $profile */
function personWithPhotos(array $profile = []): User
{
    return User::factory()->has(Profile::factory()->state($profile))->create();
}

function addPhoto(User $user, string $date = '2026-03-10', PhotoPose $pose = PhotoPose::FrontRelaxed): ProgressPhoto
{
    return app(AddPhoto::class)->handle($user, $date, $pose, PlaceholderPhoto::upload());
}

it('saves a photo with its date and pose', function (string $date, array $profile) {
    $user = personWithPhotos($profile);

    $this->actingAs($user)
        ->from(route('body', ['part' => 'photos']))
        ->post(route('photos.store'), ['photo' => PlaceholderPhoto::upload(), 'date' => $date, 'pose' => 'side_chest'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('body', ['part' => 'photos']));

    $photo = $user->progressPhotos()->sole();
    expect($photo->date->toDateString())->toBe($date)
        ->and($photo->pose)->toBe(PhotoPose::SideChest)
        ->and(Storage::allFiles())->toBe([$photo->path]);
})->with([
    'today' => ['2026-03-10', []],
    'long ago' => ['2019-01-01', []],
    'already tomorrow where they live' => ['2026-03-11', ['timezone' => 'Pacific/Auckland']],
]);

it('refuses a missing or wrong date, pose or photo', function (array $changes, string $field) {
    $this->actingAs(personWithPhotos())
        ->post(route('photos.store'), ['photo' => PlaceholderPhoto::upload(), 'date' => '2026-03-10', 'pose' => 'side_chest', ...$changes])
        ->assertSessionHasErrors($field);

    $this->assertDatabaseEmpty('progress_photos');
    expect(Storage::allFiles())->toBe([]);
})->with([
    'tomorrow' => [['date' => '2026-03-11'], 'date'],
    'no date' => [['date' => ''], 'date'],
    'unknown pose' => [['pose' => 'handstand'], 'pose'],
    'no pose' => [['pose' => ''], 'pose'],
    'no photo' => [['photo' => null], 'photo'],
    'text for a photo' => [['photo' => 'photo.jpg'], 'photo'],
]);

it('keeps one photo for each date and pose', function () {
    $user = personWithPhotos();
    $first = addPhoto($user);

    $this->actingAs($user)
        ->post(route('photos.store'), ['photo' => PlaceholderPhoto::upload(), 'date' => '2026-03-10', 'pose' => 'front_relaxed'])
        ->assertSessionHasErrors(['pose' => 'You already have a photo of this pose on this date. Delete it first to replace it.']);

    expect($user->progressPhotos()->sole()->is($first))->toBeTrue()
        ->and(Storage::allFiles())->toBe([$first->path]);

    // Another person can have the same date and pose.
    addPhoto(personWithPhotos());
    $this->assertDatabaseCount('progress_photos', 2);
});

it('keeps at most 500 photos for each person', function () {
    $user = personWithPhotos();
    ProgressPhoto::factory()->for($user)->count(499)->sequence(
        fn ($sequence): array => ['date' => now()->subDays($sequence->index + 1)->toDateString()],
    )->create();
    $add = fn (string $pose) => $this->actingAs($user)
        ->post(route('photos.store'), ['photo' => PlaceholderPhoto::upload(), 'date' => '2026-03-10', 'pose' => $pose]);

    $add('front_relaxed')->assertSessionHasNoErrors();
    $add('back_relaxed')->assertSessionHasErrors(['photo' => 'You have 500 photos, which is the most you can keep. Delete one first.']);

    expect($user->progressPhotos()->count())->toBe(500);
});

it('opens a photo for its owner, and lets nothing store it', function () {
    $user = personWithPhotos();
    $photo = addPhoto($user);

    $response = $this->actingAs($user)->get(route('photos.show', $photo->id))->assertOk();

    expect($response->getContent())->toBe(Storage::get($photo->path))
        ->and($response->headers->get('Content-Type'))->toBe('image/jpeg')
        ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($response->headers->get('Cache-Control'))->toContain('private')->toContain('no-store')->not->toContain('public');
});

it('hides a photo from everyone else', function (string $method, string $route) {
    $photo = addPhoto(personWithPhotos());

    $this->actingAs(personWithPhotos())->{$method}(route($route, $photo->id))->assertNotFound();

    $this->assertModelExists($photo);
    Storage::assertExists($photo->path);
})->with([['get', 'photos.show'], ['delete', 'photos.destroy']]);

it('asks for a sign-in and a verified email first', function (string $method, string $route) {
    $photo = addPhoto($user = personWithPhotos());

    $this->{$method}(route($route, $photo->id))->assertRedirect(route('login'));

    $user->forceFill(['email_verified_at' => null])->save();
    $this->actingAs($user)->{$method}(route($route, $photo->id))->assertRedirect(route('verification.notice'));

    $this->assertModelExists($photo);
})->with([['get', 'photos.show'], ['delete', 'photos.destroy']]);

it('has an address that can\'t be guessed, and no other', function () {
    $user = personWithPhotos();
    $photo = addPhoto($user);

    expect(Str::isUuid($photo->id, 4))->toBeTrue()
        // Laravel can serve files of the local disk by their path. That is off.
        ->and(Route::has('storage.local'))->toBeFalse();

    $this->actingAs($user)->get('/storage/'.$photo->path)->assertNotFound();
    $this->get('/photos/1')->assertNotFound();
});

it('says not found when the file is gone', function () {
    $user = personWithPhotos();
    $photo = addPhoto($user);
    Storage::delete($photo->path);

    $this->actingAs($user)->get(route('photos.show', $photo->id))->assertNotFound();
});

it('shows photos by date, newest first, each date in the order of the poses', function () {
    $user = personWithPhotos();
    $old = addPhoto($user, '2026-01-05', PhotoPose::BackRelaxed);
    $back = addPhoto($user, '2026-03-01', PhotoPose::BackRelaxed);
    $front = addPhoto($user, '2026-03-01', PhotoPose::FrontRelaxed);
    addPhoto(personWithPhotos());

    $props = $this->actingAs($user)->get(route('body', ['part' => 'photos']))->assertOk()->inertiaProps();

    expect($props['part'])->toBe('photos')
        ->and($props['photos'])->toBe([
            ['id' => $front->id, 'date' => '2026-03-01', 'pose' => 'front_relaxed', 'width' => 60, 'height' => 80],
            ['id' => $back->id, 'date' => '2026-03-01', 'pose' => 'back_relaxed', 'width' => 60, 'height' => 80],
            ['id' => $old->id, 'date' => '2026-01-05', 'pose' => 'back_relaxed', 'width' => 60, 'height' => 80],
        ])
        ->and(array_column($props['poses'], 'value'))->toBe([
            'front_relaxed', 'side_relaxed', 'back_relaxed', 'front_double_biceps', 'back_double_biceps',
            'front_lat_spread', 'side_chest', 'side_triceps', 'legs_front', 'legs_back',
        ]);
});

it('never sends where a file is stored', function () {
    $user = personWithPhotos();
    $photo = addPhoto($user);

    $this->actingAs($user)->get(route('body', ['part' => 'photos']))->assertOk()
        ->assertDontSee('progress-photos')->assertDontSee($photo->path);
});

it('is there for someone tracking only', function () {
    $user = personWithPhotos(['tracking_only' => true]);

    $this->actingAs($user)
        ->post(route('photos.store'), ['photo' => PlaceholderPhoto::upload(), 'date' => '2026-03-10', 'pose' => 'side_chest'])
        ->assertSessionHasNoErrors();

    $props = $this->get(route('body', ['part' => 'photos']))->assertOk()->inertiaProps();
    expect($props['photos'])->toHaveCount(1)->and($props['parts'])->toBe(['photos', 'measurements']);
});

it('deletes a photo with its file', function () {
    $user = personWithPhotos();
    $gone = addPhoto($user);
    $kept = addPhoto($user, '2026-03-01');

    $this->actingAs($user)->delete(route('photos.destroy', $gone->id))->assertSessionHasNoErrors()->assertRedirect();

    $this->assertModelMissing($gone);
    expect(Storage::allFiles())->toBe([$kept->path]);
});
