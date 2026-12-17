<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageUploadService
{
    /**
     * Convert an uploaded image (JPEG, PNG, GIF, WebP) to WebP and store it on S3.
     */
    public function storeAsWebp(UploadedFile $file, string $folder, int $quality = 82, string $disk = 's3'): string
    {
        $folder = trim($folder, '/');
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: '');

        // If already WebP or GD WebP is unavailable, store directly
        if ($ext === 'webp' || ! function_exists('imagewebp')) {
            return $file->store($folder, $disk);
        }

        $realPath = $file->getRealPath();
        if (! $realPath || ! is_file($realPath)) {
            return $file->store($folder, $disk);
        }

        $image = match ($ext) {
            'jpg', 'jpeg' => @imagecreatefromjpeg($realPath),
            'png' => @imagecreatefrompng($realPath),
            'gif' => @imagecreatefromgif($realPath),
            default => @imagecreatefromstring((string) file_get_contents($realPath)),
        };

        if (! $image) {
            return $file->store($folder, $disk);
        }

        // Preserve transparency for PNG/GIF
        if (function_exists('imagepalettetotruecolor')) {
            @imagepalettetotruecolor($image);
        }
        @imagealphablending($image, true);
        @imagesavealpha($image, true);

        ob_start();
        $ok = @imagewebp($image, null, $quality);
        $webpData = ob_get_clean();
        @imagedestroy($image);

        if (! $ok || $webpData === false || $webpData === '') {
            return $file->store($folder, $disk);
        }

        $filename = Str::random(40) . '.webp';
        $path = ($folder !== '' ? $folder . '/' : '') . $filename;

        Storage::disk($disk)->put($path, $webpData);

        return $path;
    }
}
