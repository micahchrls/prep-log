<?php

use App\Models\Profile;
use App\Models\ProgressPhoto;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\Support\PlaceholderPhoto;

beforeEach(function () {
    $this->travelTo('2026-03-10 12:00:00');
    Storage::fake(config('filesystems.default'));
    $this->user = User::factory()->has(Profile::factory())->create();
});

function uploadPhoto(UploadedFile $photo): TestResponse
{
    return test()->actingAs(test()->user)
        ->post(route('photos.store'), ['photo' => $photo, 'date' => '2026-03-10', 'pose' => 'front_relaxed']);
}

/** The stored file of the only photo. */
function storedPhoto(): string
{
    return Storage::get(ProgressPhoto::sole()->path);
}

/** A disk that fails at one thing. */
function brokenDisk(string $method): void
{
    $disk = Mockery::mock(FilesystemAdapter::class);
    $disk->shouldReceive($method)->once()->andReturnFalse();
    $disk->shouldReceive('delete')->andReturnTrue();
    Storage::set(config('filesystems.default'), $disk);
}

it('stores every accepted type as a new JPEG', function (string $type, string $name) {
    uploadPhoto(PlaceholderPhoto::upload($type, name: $name))->assertSessionHasNoErrors();

    expect(getimagesizefromstring(storedPhoto())['mime'])->toBe('image/jpeg')
        ->and(PlaceholderPhoto::cornersOf(storedPhoto()))->toBe(['red', 'green', 'blue', 'yellow'])
        ->and(ProgressPhoto::sole()->path)->toEndWith('.jpg');
})->with([
    ['jpeg', 'photo.jpg'],
    ['png', 'photo.png'],
    ['webp', 'photo.webp'],
    'by content, not by name' => ['png', 'photo.txt'],
]);

it('refuses other files, whatever their name', function (Closure $file, string $message) {
    uploadPhoto($file())->assertSessionHasErrors(['photo' => $message]);

    $this->assertDatabaseEmpty('progress_photos');
    expect(Storage::allFiles())->toBe([]);
})->with([
    'text' => [fn () => PlaceholderPhoto::file('photo.jpg', 'not a photo'), 'Choose a JPEG, PNG or WebP photo.'],
    'code' => [fn () => PlaceholderPhoto::file('photo.jpg', '<?php echo 1;'), 'Choose a JPEG, PNG or WebP photo.'],
    'svg' => [fn () => PlaceholderPhoto::file('photo.jpg', '<svg xmlns="http://www.w3.org/2000/svg"/>'), 'Choose a JPEG, PNG or WebP photo.'],
    'gif' => [fn () => PlaceholderPhoto::upload('gif'), 'Choose a JPEG, PNG or WebP photo.'],
    'only the start of a photo' => [fn () => PlaceholderPhoto::file('photo.png', substr(PlaceholderPhoto::bytes('png'), 0, 40)), 'This photo can\'t be opened. Try another one.'],
    'over 2 MB' => [fn () => PlaceholderPhoto::file('photo.jpg', str_pad(PlaceholderPhoto::bytes(), 2048 * 1024 + 1, "\0")), 'Choose a photo of at most 2 MB.'],
]);

it('refuses a photo with too many pixels before opening it', function () {
    // A PNG header that claims 5,000 by 5,000 pixels.
    $png = PlaceholderPhoto::bytes('png');
    $header = 'IHDR'.pack('N2', 5000, 5000).substr($png, 24, 5);
    $huge = substr($png, 0, 12).$header.pack('N', crc32($header)).substr($png, 33);

    uploadPhoto(PlaceholderPhoto::file('photo.png', $huge))
        ->assertSessionHasErrors(['photo' => 'This photo has too many pixels. Choose a smaller one.']);

    $this->assertDatabaseEmpty('progress_photos');
});

it('shrinks to 1,600 pixels and never enlarges', function (int $width, int $height, array $stored) {
    uploadPhoto(PlaceholderPhoto::upload(width: $width, height: $height))->assertSessionHasNoErrors();

    $photo = ProgressPhoto::sole();
    expect([$photo->width, $photo->height])->toBe($stored)
        ->and(array_slice(getimagesizefromstring(storedPhoto()), 0, 2))->toBe($stored);
})->with([
    'tall' => [2400, 3200, [1200, 1600]],
    'wide' => [3200, 1000, [1600, 500]],
    'small' => [60, 80, [60, 80]],
    'a thin line' => [3200, 1, [1600, 1]],
]);

it('removes the camera and the place', function () {
    $photo = PlaceholderPhoto::fromPhone();
    $sent = exif_read_data($photo->getRealPath());
    expect($sent['Make'])->toBe('TestCam')->and($sent['GPSLatitudeRef'])->toBe('N');

    uploadPhoto($photo)->assertSessionHasNoErrors();

    expect(storedPhoto())->not->toContain('TestCam')->not->toContain('Exif')
        ->and(ProgressPhoto::sole()->getAttributes())->not->toContain('IMG_0001.jpg');
});

it('turns a photo the right way up', function (int $orientation, array $corners, array $size) {
    uploadPhoto(PlaceholderPhoto::fromPhone($orientation))->assertSessionHasNoErrors();

    expect(PlaceholderPhoto::cornersOf(storedPhoto()))->toBe($corners)
        ->and([ProgressPhoto::sole()->width, ProgressPhoto::sole()->height])->toBe($size);
})->with([
    'upright' => [1, ['red', 'green', 'blue', 'yellow'], [60, 80]],
    'mirrored' => [2, ['green', 'red', 'yellow', 'blue'], [60, 80]],
    'upside down' => [3, ['yellow', 'blue', 'green', 'red'], [60, 80]],
    'upside down and mirrored' => [4, ['blue', 'yellow', 'red', 'green'], [60, 80]],
    'on its side and mirrored' => [5, ['red', 'blue', 'green', 'yellow'], [80, 60]],
    'on its side' => [6, ['blue', 'red', 'yellow', 'green'], [80, 60]],
    'on its other side and mirrored' => [7, ['yellow', 'green', 'blue', 'red'], [80, 60]],
    'on its other side' => [8, ['green', 'yellow', 'red', 'blue'], [80, 60]],
    'unknown' => [99, ['red', 'green', 'blue', 'yellow'], [60, 80]],
]);

it('puts a see-through photo on white', function () {
    uploadPhoto(PlaceholderPhoto::transparent())->assertSessionHasNoErrors();

    expect(PlaceholderPhoto::cornersOf(storedPhoto()))->toBe(array_fill(0, 4, 'ffffff'));
});

it('leaves no record when the file can\'t be stored', function () {
    brokenDisk('put');

    uploadPhoto(PlaceholderPhoto::upload())->assertSessionHasErrors(['photo' => 'The photo couldn\'t be saved. Try again.']);

    $this->assertDatabaseEmpty('progress_photos');
});

it('leaves no file when the record can\'t be saved', function () {
    ProgressPhoto::created(fn () => throw new RuntimeException('No record.'));

    uploadPhoto(PlaceholderPhoto::upload())->assertServerError();

    $this->assertDatabaseEmpty('progress_photos');
    expect(Storage::allFiles())->toBe([]);
});

it('keeps the record when the file can\'t be deleted, and says so', function () {
    uploadPhoto(PlaceholderPhoto::upload());
    $photo = ProgressPhoto::sole();
    $disk = Mockery::mock(FilesystemAdapter::class);
    $disk->shouldReceive('delete')->once()->andReturnFalse();
    Storage::set(config('filesystems.default'), $disk);

    $this->delete(route('photos.destroy', $photo->id))
        ->assertRedirect()
        ->assertSessionHas('inertia.flash_data', fn (array $flash): bool => $flash['toast']['type'] === 'error');

    $this->assertModelExists($photo);
});
