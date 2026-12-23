<?php

namespace App\Photos;

use GdImage;
use Illuminate\Validation\ValidationException;

/**
 * A photo as it is stored: a new JPEG that keeps nothing of the original file but its picture.
 *
 * Drawing it again removes the place, the camera and anything hidden in the file.
 */
final readonly class StoredImage
{
    private const int LONGEST_SIDE = 1600;

    /** Opening a photo takes 4 bytes of memory a pixel, and PHP often has 128 MB. */
    private const int MAX_PIXELS = 16_000_000;

    private const int QUALITY = 85;

    private function __construct(public string $bytes, public int $width, public int $height) {}

    /**
     * @param  string  $path  of a JPEG, PNG or WebP
     */
    public static function from(string $path): self
    {
        // The size comes from the header, so a photo that is too large is never opened.
        $size = @getimagesize($path);

        if ($size === false || $size[0] < 1 || $size[1] < 1) {
            self::refuse(__('This photo can\'t be opened. Try another one.'));
        }

        if ($size[0] * $size[1] > self::MAX_PIXELS) {
            self::refuse(__('This photo has too many pixels. Choose a smaller one.'));
        }

        $image = @imagecreatefromstring((string) file_get_contents($path));

        if ($image === false) {
            self::refuse(__('This photo can\'t be opened. Try another one.'));
        }

        $image = self::upright(self::redraw($image), self::orientation($path, $size[2]));

        ob_start();
        imagejpeg($image, quality: self::QUALITY);

        return new self((string) ob_get_clean(), imagesx($image), imagesy($image));
    }

    /**
     * Draw it on white, because a JPEG can't be see-through, and shrink it if it is too large.
     */
    private static function redraw(GdImage $original): GdImage
    {
        [$width, $height] = [imagesx($original), imagesy($original)];
        $scale = min(1, self::LONGEST_SIDE / max($width, $height));
        [$newWidth, $newHeight] = [max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale))];

        $image = imagecreatetruecolor($newWidth, $newHeight);
        imagefill($image, 0, 0, 0xFFFFFF);
        imagecopyresampled($image, $original, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        return $image;
    }

    /**
     * How the camera was held, as a number from 1 to 8. A phone often stores a photo on its side with this beside it.
     */
    private static function orientation(string $path, int $type): int
    {
        $exif = $type === IMAGETYPE_JPEG ? @exif_read_data($path) : false;
        $orientation = is_array($exif) ? $exif['Orientation'] ?? 1 : 1;

        return is_int($orientation) ? $orientation : 1;
    }

    private static function upright(GdImage $image, int $orientation): GdImage
    {
        // GD turns counterclockwise.
        $image = match ($orientation) {
            3, 4 => imagerotate($image, 180, 0),
            5, 6 => imagerotate($image, 270, 0),
            7, 8 => imagerotate($image, 90, 0),
            default => $image,
        };

        if ($image === false) {
            self::refuse(__('This photo can\'t be opened. Try another one.'));
        }

        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        }

        return $image;
    }

    private static function refuse(string $message): never
    {
        throw ValidationException::withMessages(['photo' => $message]);
    }
}
