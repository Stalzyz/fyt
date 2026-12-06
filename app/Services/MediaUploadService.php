<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class MediaUploadService
{
    /**
     * Store an uploaded image with automatic GD resizing & compression.
     * Falls back cleanly to standard Storage::putFileAs for SVG/ICO or if GD is unavailable.
     */
    public static function storeImage(
        UploadedFile $file,
        string $directory,
        string $filename,
        int $maxWidth = 600,
        int $quality = 82
    ): string {
        $dir = trim($directory, '/');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $disk = config('filesystems.default', 'local');

        // Keep vector/icon formats untouched
        if (in_array($ext, ['svg', 'ico'], true) || ! function_exists('imagecreatefromstring')) {
            Storage::disk($disk)->putFileAs($dir, $file, $filename);
            self::mirrorToPublicStorageIfLocal($disk, $dir, $filename, $file->getRealPath());

            return $filename;
        }

        $raw = @file_get_contents($file->getRealPath());
        $src = $raw ? @imagecreatefromstring($raw) : false;

        if (! $src) {
            Storage::disk($disk)->putFileAs($dir, $file, $filename);
            self::mirrorToPublicStorageIfLocal($disk, $dir, $filename, $file->getRealPath());

            return $filename;
        }

        $width = imagesx($src);
        $height = imagesy($src);

        if ($width > $maxWidth && $width > 0) {
            $newWidth = $maxWidth;
            $newHeight = (int) max(1, round(($height / $width) * $newWidth));
            $dst = imagecreatetruecolor($newWidth, $newHeight);

            if (in_array($ext, ['png', 'webp'], true)) {
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
                $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
                imagefilledrectangle($dst, 0, 0, $newWidth, $newHeight, $transparent);
            }

            imagecopyresampled($dst, $src, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
            imagedestroy($src);
            $src = $dst;
        }

        ob_start();
        if ($ext === 'png') {
            imagesavealpha($src, true);
            imagepng($src, null, 7);
        } elseif ($ext === 'webp' && function_exists('imagewebp')) {
            imagewebp($src, null, $quality);
        } else {
            imagejpeg($src, null, $quality);
        }
        $compressed = ob_get_clean();
        imagedestroy($src);

        if ($compressed !== false && strlen($compressed) > 0) {
            Storage::disk($disk)->put($dir . '/' . $filename, $compressed);
            if ($disk === 'local') {
                Storage::disk('public')->put($dir . '/' . $filename, $compressed);
            }
        } else {
            Storage::disk($disk)->putFileAs($dir, $file, $filename);
        }

        return $filename;
    }

    protected static function mirrorToPublicStorageIfLocal(string $disk, string $dir, string $filename, ?string $sourcePath): void
    {
        if ($disk === 'local' && $sourcePath && is_file($sourcePath)) {
            $bytes = @file_get_contents($sourcePath);
            if ($bytes !== false) {
                Storage::disk('public')->put($dir . '/' . $filename, $bytes);
            }
        }
    }
}
