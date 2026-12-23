<?php

namespace App\Support;

/** Re-encodes a signature as a PNG small enough for a printout. */
final class SignatureImage
{
    public const MAX_SOURCE = 4096;

    private const MAX_WIDTH = 800;

    private const MAX_HEIGHT = 400;

    public static function toPng(string $binary): ?string
    {
        $size = @getimagesizefromstring($binary);

        // Dimensions are checked before decoding, which is what costs the memory.
        if (! $size || ! in_array($size[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG], true)
            || max($size[0], $size[1]) > self::MAX_SOURCE) {
            return null;
        }

        $image = @imagecreatefromstring($binary);

        if ($image === false) {
            return null;
        }

        if ($size[2] === IMAGETYPE_JPEG) {
            $image = self::upright($image, $binary);
        }

        $scale = min(1, self::MAX_WIDTH / imagesx($image), self::MAX_HEIGHT / imagesy($image));
        $width = max(1, (int) round(imagesx($image) * $scale));
        $height = max(1, (int) round(imagesy($image) * $scale));

        $canvas = imagecreatetruecolor($width, $height);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));

        ob_start();
        imagepng($canvas);

        return ob_get_clean();
    }

    /** Phones store a rotation in EXIF, which re-encoding drops. */
    private static function upright(\GdImage $image, string $binary): \GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $stream = fopen('php://memory', 'r+');
        fwrite($stream, $binary);
        rewind($stream);
        $orientation = @exif_read_data($stream)['Orientation'] ?? 1;
        fclose($stream);

        $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;

        return $angle ? imagerotate($image, $angle, 0) : $image;
    }
}
