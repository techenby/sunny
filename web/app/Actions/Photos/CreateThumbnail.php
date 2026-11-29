<?php

declare(strict_types=1);

namespace App\Actions\Photos;

use GdImage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CreateThumbnail
{
    public const SIZE = 300;

    public const int MAX_PIXELS = 50_000_000;

    public const int MAX_KILOBYTES = 10_240;

    public const string DIMENSIONS_RULE = 'dimensions:max_width=10000,max_height=10000';

    public function handle(string $photoPath): ?string
    {
        $contents = Storage::get($photoPath);

        if ($contents === null) {
            return null;
        }

        $size = @getimagesizefromstring($contents);

        if ($size === false || $size[0] * $size[1] > self::MAX_PIXELS) {
            return null;
        }

        $image = @imagecreatefromstring($contents);

        if (! $image instanceof GdImage) {
            return null;
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, self::SIZE / max($width, $height));

        $thumbnail = imagecreatetruecolor(max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
        imagefill($thumbnail, 0, 0, (int) imagecolorallocate($thumbnail, 255, 255, 255));
        imagecopyresampled($thumbnail, $image, 0, 0, 0, 0, imagesx($thumbnail), imagesy($thumbnail), $width, $height);
        unset($image);
        $thumbnail = $this->orient($thumbnail, $contents);

        ob_start();
        imagejpeg($thumbnail, null, 80);
        $jpeg = (string) ob_get_clean();

        $path = $this->pathFor($photoPath);

        return Storage::put($path, $jpeg) ? $path : null;
    }

    public function copy(string $thumbPath, string $photoPath): ?string
    {
        $path = $this->pathFor($photoPath);

        return Storage::copy($thumbPath, $path) ? $path : null;
    }

    private function pathFor(string $photoPath): string
    {
        return dirname($photoPath) . '/thumbs/' . pathinfo($photoPath, PATHINFO_FILENAME) . '-' . Str::lower(Str::random(8)) . '.jpg';
    }

    private function orient(GdImage $image, string $contents): GdImage
    {
        if (! function_exists('exif_read_data') || ! str_starts_with($contents, "\xFF\xD8")) {
            return $image;
        }

        $stream = fopen('php://memory', 'r+');
        fwrite($stream, $contents);
        rewind($stream);
        $exif = @exif_read_data($stream);
        fclose($stream);

        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        }

        $rotated = match ($orientation) {
            3, 4 => imagerotate($image, 180, 0),
            6, 7 => imagerotate($image, -90, 0),
            5, 8 => imagerotate($image, 90, 0),
            default => $image,
        };

        return $rotated instanceof GdImage ? $rotated : $image;
    }
}
