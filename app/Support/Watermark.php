<?php

namespace App\Support;

use GdImage;
use RuntimeException;

/**
 * Stamps a repeated, see-through text mark across an image (plus a stronger one
 * in the bottom-right corner), so a screenshot or saved copy still names its owner.
 */
class Watermark
{
    public const TEXT = '© PI_Worldwide';

    /** Returns the watermarked image, encoded in the same format as the input. */
    public static function apply(string $binary, string $extension, string $text = self::TEXT): string
    {
        $source = @imagecreatefromstring($binary);
        if (! $source instanceof GdImage) {
            throw new RuntimeException('Not an image GD can read.');
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $image = imagecreatetruecolor($width, $height);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
        imagecopy($image, $source, 0, 0, 0, 0, $width, $height);
        imagealphablending($image, true);

        $font = resource_path('fonts/IBMPlexSans-SemiBold.ttf');
        if (function_exists('imagettftext') && is_file($font)) {
            self::stampTtf($image, $width, $height, $font, $text);
        } else {
            self::stampBitmap($image, $width, $height, $text);
        }

        return self::encode($image, $extension);
    }

    /** Diagonal tiles of faint text, light with a dark edge so it shows on any background. */
    private static function stampTtf(GdImage $image, int $width, int $height, string $font, string $text): void
    {
        $size = max(12, (int) round(min($width, $height) * 0.045));
        $angle = 30;
        $box = imagettfbbox($size, 0, $font, $text);
        $textWidth = abs($box[2] - $box[0]);
        // Rotated text climbs by width·sin(angle); rows must be further apart than that.
        $stepX = (int) ($textWidth * 1.9);
        $stepY = (int) max($size * 5, $textWidth * sin(deg2rad($angle)) + $size * 3);

        $light = imagecolorallocatealpha($image, 255, 255, 255, 96);
        $dark = imagecolorallocatealpha($image, 0, 0, 0, 108);

        for ($y = -$height, $row = 0; $y < $height * 2; $y += $stepY, $row++) {
            $shift = ($row % 2) * intdiv($stepX, 2);
            for ($x = -$width; $x < $width * 2; $x += $stepX) {
                imagettftext($image, $size, $angle, $x + $shift + 1, $y + 1, $dark, $font, $text);
                imagettftext($image, $size, $angle, $x + $shift, $y, $light, $font, $text);
            }
        }

        // Corner mark, easier to read than the tiles.
        $cornerSize = max(12, (int) round(min($width, $height) * 0.05));
        $cbox = imagettfbbox($cornerSize, 0, $font, $text);
        $cx = $width - abs($cbox[2] - $cbox[0]) - (int) ($cornerSize * 0.8);
        $cy = $height - (int) ($cornerSize * 0.8);
        imagettftext($image, $cornerSize, 0, $cx + 2, $cy + 2, imagecolorallocatealpha($image, 0, 0, 0, 60), $font, $text);
        imagettftext($image, $cornerSize, 0, $cx, $cy, imagecolorallocatealpha($image, 255, 255, 255, 30), $font, $text);
    }

    /** Fallback for servers without FreeType: GD's built-in font, tiled without rotation. */
    private static function stampBitmap(GdImage $image, int $width, int $height, string $text): void
    {
        $text = str_replace('©', '(c)', $text);
        $font = 5;
        $textWidth = imagefontwidth($font) * strlen($text);
        $light = imagecolorallocatealpha($image, 255, 255, 255, 80);
        $dark = imagecolorallocatealpha($image, 0, 0, 0, 100);

        for ($y = 10, $row = 0; $y < $height; $y += 60, $row++) {
            for ($x = ($row % 2) * (int) ($textWidth * 0.9) - $textWidth; $x < $width; $x += (int) ($textWidth * 1.8)) {
                imagestring($image, $font, $x + 1, $y + 1, $text, $dark);
                imagestring($image, $font, $x, $y, $text, $light);
            }
        }
    }

    private static function encode(GdImage $image, string $extension): string
    {
        ob_start();
        match (strtolower($extension)) {
            'jpg', 'jpeg' => imagejpeg($image, null, 90),
            'webp' => imagewebp($image, null, 90),
            default => imagepng($image, null, 6),
        };

        return (string) ob_get_clean();
    }

    /** File extension the encoded output uses (GIF and others become PNG). */
    public static function outputExtension(string $extension): string
    {
        return in_array(strtolower($extension), ['jpg', 'jpeg', 'webp'], true) ? strtolower($extension) : 'png';
    }
}
