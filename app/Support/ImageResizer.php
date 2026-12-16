<?php

namespace App\Support;

use GdImage;
use RuntimeException;

/**
 * Makes the WebP copies of one uploaded image with GD. Phone photos are
 * turned upright first (EXIF orientation), and copies are never wider than
 * the original.
 */
class ImageResizer
{
    public const QUALITY = 80;

    /**
     * @return array{width: int, height: int, copies: array<int, string>} WebP bytes by width.
     */
    public static function copies(string $bytes): array
    {
        $image = @imagecreatefromstring($bytes);
        if (! $image instanceof GdImage) {
            throw new RuntimeException('Not an image GD can read.');
        }

        $image = self::upright($image, $bytes);
        imagepalettetotruecolor($image);
        imagealphablending($image, true);
        imagesavealpha($image, true);

        $width = imagesx($image);
        $height = imagesy($image);

        $widths = array_values(array_filter(Media::WIDTHS, fn (int $w) => $w < $width));
        if ($width < max(Media::WIDTHS)) {
            $widths[] = $width;
        }

        $copies = [];
        foreach ($widths as $w) {
            $h = max(1, (int) round($height * $w / $width));
            $copy = imagecreatetruecolor($w, $h);
            imagealphablending($copy, false);
            imagesavealpha($copy, true);
            imagecopyresampled($copy, $image, 0, 0, 0, 0, $w, $h, $width, $height);

            ob_start();
            imagewebp($copy, null, self::QUALITY);
            $copies[$w] = (string) ob_get_clean();
        }

        return ['width' => $width, 'height' => $height, 'copies' => $copies];
    }

    /** Apply the EXIF orientation of a JPEG, so a phone photo isn't shown sideways. */
    private static function upright(GdImage $image, string $bytes): GdImage
    {
        if (! function_exists('exif_read_data') || ! str_starts_with($bytes, "\xFF\xD8")) {
            return $image;
        }

        $exif = @exif_read_data('data://image/jpeg;base64,'.base64_encode($bytes));
        $orientation = (int) ($exif['Orientation'] ?? 1);

        $rotated = match ($orientation) {
            3, 4 => imagerotate($image, 180, 0),
            5, 6 => imagerotate($image, -90, 0),
            7, 8 => imagerotate($image, 90, 0),
            default => $image,
        };
        if (! $rotated instanceof GdImage) {
            return $image;
        }

        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($rotated, IMG_FLIP_HORIZONTAL);
        }

        return $rotated;
    }
}
