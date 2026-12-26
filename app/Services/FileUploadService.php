<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Every image is redrawn as WebP in two sizes. This removes hidden content and
 * location data, and keeps pages light on slow connections.
 */
class FileUploadService
{
    private const LARGE = 1200;

    private const SMALL = 480;

    private const THUMB = 200;

    // Decoding needs about 5 bytes per pixel: larger pictures could exhaust the memory.
    private const MAX_PIXELS = 24_000_000;

    public function uploadImage(UploadedFile $file, string $folder, string $field = 'image'): string
    {
        return $this->storeFrom($file->getRealPath(), $folder)
            ?? throw ValidationException::withMessages([$field => "Cette image n'est pas lisible ou elle est trop grande."]);
    }

    /** Returns the stored path, or null when the file is not a usable picture. */
    public function storeFrom(string $source, string $folder, ?string $name = null): ?string
    {
        $info = @getimagesize($source);

        if (! $info || $info[0] * $info[1] > self::MAX_PIXELS) {
            return null;
        }

        $image = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($source),
            IMAGETYPE_PNG => @imagecreatefrompng($source),
            IMAGETYPE_WEBP => @imagecreatefromwebp($source),
            default => false,
        };

        if (! $image) {
            return null;
        }

        imagepalettetotruecolor($image);
        $image = $this->straighten($image, $source, $info[2]);
        $base = $folder.'/'.($name ?? Str::uuid());
        Storage::disk('public')->put("$base.webp", $this->webp($image, self::LARGE, 76));
        Storage::disk('public')->put("$base-480.webp", $this->webp($image, self::SMALL, 70));
        Storage::disk('public')->put("$base-200.webp", $this->webp($image, self::THUMB, 68));

        return "$base.webp";
    }

    public function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete(array_unique([$path, self::smallPath($path), self::thumbPath($path)]));
        }
    }

    public static function smallPath(string $path): string
    {
        return str_ends_with($path, '.webp') ? substr($path, 0, -5).'-480.webp' : $path;
    }

    public static function thumbPath(string $path): string
    {
        return str_ends_with($path, '.webp') ? substr($path, 0, -5).'-200.webp' : $path;
    }

    private function webp(GdImage $image, int $maxSide, int $quality): string
    {
        $ratio = min(1, $maxSide / max(imagesx($image), imagesy($image)));
        $resized = $ratio < 1 ? imagescale($image, (int) round(imagesx($image) * $ratio)) : $image;
        imagesavealpha($resized, true);
        ob_start();
        imagewebp($resized, null, $quality);

        return ob_get_clean();
    }

    private function straighten(GdImage $image, string $source, int $type): GdImage
    {
        $orientation = $type === IMAGETYPE_JPEG && function_exists('exif_read_data')
            ? (@exif_read_data($source)['Orientation'] ?? 1)
            : 1;
        $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;

        return $angle ? imagerotate($image, $angle, 0) : $image;
    }
}
