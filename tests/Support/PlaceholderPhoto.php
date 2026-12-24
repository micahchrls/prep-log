<?php

namespace Tests\Support;

use GdImage;
use Illuminate\Http\UploadedFile;

/** Photos of nobody: four coloured quarters, drawn in code. */
class PlaceholderPhoto
{
    /** The colour of each corner: top left, top right, bottom left, bottom right. */
    private const array CORNERS = ['red' => 0xFF0000, 'green' => 0x00FF00, 'blue' => 0x0000FF, 'yellow' => 0xFFFF00];

    public static function upload(string $type = 'jpeg', int $width = 60, int $height = 80, string $name = 'photo.jpg'): UploadedFile
    {
        return self::file($name, self::bytes($type, $width, $height));
    }

    /** A real upload. Laravel's fake one takes its type from its name, which would hide mistakes. */
    public static function file(string $name, string $bytes): UploadedFile
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'photo');
        file_put_contents($path, $bytes);

        return new UploadedFile($path, $name, test: true);
    }

    public static function bytes(string $type = 'jpeg', int $width = 60, int $height = 80): string
    {
        $image = self::draw($width, $height);

        return self::capture(fn (): bool => match ($type) {
            'jpeg' => imagejpeg($image, quality: 95),
            'png' => imagepng($image),
            'webp' => imagewebp($image),
            'gif' => imagegif($image),
        });
    }

    /** A JPEG as a phone saves it, with a camera, a place and how the phone was held. */
    public static function fromPhone(int $orientation = 1, int $width = 60, int $height = 80): UploadedFile
    {
        // Three entries: the maker, the orientation and where the location starts.
        $maker = "TestCam\0";
        $tiff = "II*\0".pack('V', 8).pack('v', 3)
            .pack('vvVV', 0x010F, 2, strlen($maker), 50)
            .pack('vvVvv', 0x0112, 3, 1, $orientation, 0)
            .pack('vvVV', 0x8825, 4, 1, 58)
            .pack('V', 0).$maker;
        // Two entries: north, and 52 degrees, 5 minutes and 4 seconds.
        $tiff .= pack('v', 2)
            .pack('vvV', 0x0001, 2, 2)."N\0\0\0"
            .pack('vvVV', 0x0002, 5, 3, 88)
            .pack('V', 0).pack('V6', 52, 1, 5, 1, 4, 1);

        $exif = "Exif\0\0".$tiff;
        $jpeg = self::bytes('jpeg', $width, $height);

        return self::file(
            'IMG_0001.jpg',
            substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2),
        );
    }

    /** A see-through PNG. */
    public static function transparent(): UploadedFile
    {
        $image = imagecreatetruecolor(60, 80);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));

        return self::file('photo.png', self::capture(fn (): bool => imagepng($image)));
    }

    /**
     * The colours of the corners: top left, top right, bottom left, bottom right.
     *
     * @return list<string>
     */
    public static function cornersOf(string $bytes): array
    {
        $image = imagecreatefromstring($bytes);
        [$right, $bottom] = [imagesx($image) - 5, imagesy($image) - 5];

        return array_map(function (array $at) use ($image): string {
            $rgb = imagecolorat($image, ...$at);
            // JPEG changes colours slightly, so each channel counts as on or off.
            $clean = array_sum(array_map(
                fn (int $shift): int => ((($rgb >> $shift) & 0xFF) > 127 ? 0xFF : 0) << $shift,
                [16, 8, 0],
            ));

            return array_search($clean, self::CORNERS, true) ?: dechex($clean);
        }, [[5, 5], [$right, 5], [5, $bottom], [$right, $bottom]]);
    }

    private static function draw(int $width, int $height): GdImage
    {
        $image = imagecreatetruecolor($width, $height);
        [$x, $y] = [intdiv($width, 2), intdiv($height, 2)];

        foreach (array_values(self::CORNERS) as $corner => $colour) {
            [$left, $top] = [$corner % 2 * $x, intdiv($corner, 2) * $y];
            imagefilledrectangle($image, $left, $top, $left + $x, $top + $y, $colour);
        }

        return $image;
    }

    /** @param  callable(): bool  $write */
    private static function capture(callable $write): string
    {
        ob_start();
        $write();

        return (string) ob_get_clean();
    }
}
