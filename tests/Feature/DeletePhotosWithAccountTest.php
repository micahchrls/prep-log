<?php

use App\Actions\AddPhoto;
use App\Actions\DeleteAccount;
use App\Enums\PhotoPose;
use App\Models\Profile;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Tests\Support\PlaceholderPhoto;

beforeEach(fn () => Storage::fake(config('filesystems.default')));

function someoneWithTwoPhotos(): User
{
    $user = User::factory()->has(Profile::factory())->create();
    foreach ([PhotoPose::FrontRelaxed, PhotoPose::BackRelaxed] as $pose) {
        app(AddPhoto::class)->handle($user, '2026-03-01', $pose, PlaceholderPhoto::upload());
    }

    return $user;
}

it('deletes the photo files of a deleted account, and nobody else\'s', function () {
    $user = someoneWithTwoPhotos();
    $other = someoneWithTwoPhotos();
    // A file left behind by a crash has no record, and must go too.
    Storage::put("progress-photos/{$user->id}/left-behind.jpg", 'x');
    expect(Storage::allFiles())->toHaveCount(5);

    $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasNoErrors()->assertRedirect('/');

    $this->assertGuest();
    $this->assertModelMissing($user);
    $this->assertDatabaseMissing('progress_photos', ['user_id' => $user->id]);
    expect(Storage::allFiles())->toEqualCanonicalizing($other->progressPhotos()->pluck('path')->all())->toHaveCount(2);
});

it('stores nothing for an upload that waited until the account was gone', function () {
    $user = User::factory()->has(Profile::factory())->create();
    $sameUser = User::query()->findOrFail($user->id);
    app(DeleteAccount::class)->handle($sameUser);
    $disk = Mockery::mock(FilesystemAdapter::class);
    $disk->shouldNotReceive('put');
    $disk->shouldReceive('delete')->andReturnTrue();
    Storage::set(config('filesystems.default'), $disk);

    expect(fn () => app(AddPhoto::class)->handle($user, '2026-03-01', PhotoPose::FrontRelaxed, PlaceholderPhoto::upload()))
        ->toThrow(ModelNotFoundException::class);
});

it('never touches the real photos of whoever runs the tests', function () {
    // Older tests delete accounts without a fake disk.
    expect(config('filesystems.default'))->toBe('testing')
        ->and(config('filesystems.disks.testing.root'))->not->toStartWith(config('filesystems.disks.local.root'));
});

it('keeps the account and its records when the files can\'t be deleted, and says so', function () {
    $user = someoneWithTwoPhotos();
    $disk = Mockery::mock(FilesystemAdapter::class);
    $disk->shouldReceive('deleteDirectory')->once()->andReturnFalse();
    Storage::set(config('filesystems.default'), $disk);

    $this->actingAs($user)->from(route('profile.edit'))
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasErrors(['password' => 'Your photos couldn\'t be deleted, so your account is still here. Try again later.']);

    $this->assertAuthenticatedAs($user);
    $this->assertModelExists($user);
    expect($user->progressPhotos()->count())->toBe(2)->and($user->profile()->exists())->toBeTrue();
});

it('deletes the photos of demo people when they are made again', function () {
    $this->seed(DemoSeeder::class);
    $demo = User::query()->where('email', 'demo.cut@example.com')->sole();
    app(AddPhoto::class)->handle($demo, '2026-03-01', PhotoPose::FrontRelaxed, PlaceholderPhoto::upload());

    $this->seed(DemoSeeder::class);

    expect(Storage::allFiles())->toBe([]);
});
