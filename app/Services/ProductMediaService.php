<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductMediaService
{
    /**
     * Optimize (EXIF-orient, downscale, strip metadata, convert to WebP/JPEG) and store an uploaded image.
     */
    public function store(UploadedFile $file, string $directory = 'products'): string
    {
        $disk = $this->mediaDisk();
        $directory = trim($directory, '/');
        $maxWidth = max(320, (int) config('filesystems.media_max_width', 1400));
        $quality = max(40, min(95, (int) config('filesystems.media_quality', 82)));

        $optimized = $this->optimizeImage($file, $maxWidth, $quality);

        if ($optimized !== null) {
            $filename = Str::uuid()->toString().'.'.$optimized['extension'];
            $path = "{$directory}/{$filename}";

            Storage::disk($disk)->put($path, $optimized['contents'], [
                'visibility' => 'public',
                'ContentType' => $optimized['mime'],
            ]);

            return $this->resolvePublicUrl($disk, $path);
        }

        $extension = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'jpg');
        $path = $directory.'/'.Str::uuid()->toString().'.'.$extension;

        Storage::disk($disk)->putFileAs($directory, $file, basename($path), 'public');

        return $this->resolvePublicUrl($disk, $path);
    }

    /**
     * Remove a previously stored product media asset from the configured local or object storage disk.
     */
    public function delete(?string $imageUrl): void
    {
        if (! $imageUrl || str_starts_with($imageUrl, '/assets/')) {
            return;
        }

        $disk = $this->mediaDisk();

        if (str_starts_with($imageUrl, '/storage/')) {
            $relativePath = ltrim(substr($imageUrl, strlen('/storage/')), '/');
            Storage::disk('public')->delete($relativePath);
            if ($disk !== 'public') {
                Storage::disk($disk)->delete($relativePath);
            }

            return;
        }

        $diskUrl = rtrim((string) config("filesystems.disks.{$disk}.url", ''), '/');
        if ($diskUrl !== '' && str_starts_with($imageUrl, $diskUrl.'/')) {
            $relativePath = ltrim(substr($imageUrl, strlen($diskUrl)), '/');
            Storage::disk($disk)->delete($relativePath);

            return;
        }

        // Handle S3 virtual-host or path-style bucket URLs matching configured bucket name.
        $bucket = (string) config("filesystems.disks.{$disk}.bucket", '');
        if ($bucket !== '' && filter_var($imageUrl, FILTER_VALIDATE_URL)) {
            $parsedPath = ltrim((string) parse_url($imageUrl, PHP_URL_PATH), '/');
            if ($parsedPath !== '' && str_starts_with($parsedPath, $bucket.'/')) {
                $parsedPath = substr($parsedPath, strlen($bucket) + 1);
            }
            if ($parsedPath !== '' && str_starts_with($parsedPath, 'products/')) {
                Storage::disk($disk)->delete($parsedPath);
            }
        }
    }

    public function mediaDisk(): string
    {
        return (string) config('filesystems.media_disk', 'public');
    }

    private function resolvePublicUrl(string $disk, string $path): string
    {
        if ($disk === 'public') {
            return '/storage/'.ltrim($path, '/');
        }

        return Storage::disk($disk)->url($path);
    }

    /**
     * Re-encode an uploaded image using GD to cap dimensions, strip EXIF, and emit WebP (or optimized JPEG/PNG).
     *
     * @return array{contents: string, extension: string, mime: string}|null
     */
    private function optimizeImage(UploadedFile $file, int $maxWidth, int $quality): ?array
    {
        if (! extension_loaded('gd')) {
            return null;
        }

        $realPath = $file->getRealPath();
        if (! $realPath || ! is_readable($realPath)) {
            return null;
        }

        $rawBytes = @file_get_contents($realPath);
        if ($rawBytes === false) {
            return null;
        }

        $image = @imagecreatefromstring($rawBytes);
        if (! $image) {
            return null;
        }

        $sourceMime = strtolower((string) $file->getMimeType());
        if (str_contains($sourceMime, 'jpeg') || str_contains($sourceMime, 'jpg')) {
            $image = $this->applyExifOrientation($image, $realPath);
        }

        $width = imagesx($image);
        $height = imagesy($image);

        if ($width > $maxWidth && $height > 0) {
            $targetHeight = (int) max(1, round(($height * $maxWidth) / $width));
            $scaled = imagescale($image, $maxWidth, $targetHeight, IMG_BICUBIC);
            if ($scaled !== false) {
                imagedestroy($image);
                $image = $scaled;
            }
        }

        $supportsWebp = function_exists('imagewebp') && ((gd_info()['WebP Support'] ?? false) === true);

        if (! imageistruecolor($image)) {
            @imagepalettetotruecolor($image);
        }
        @imagealphablending($image, true);
        @imagesavealpha($image, true);

        ob_start();
        if ($supportsWebp) {
            $ok = @imagewebp($image, null, $quality);
            $extension = 'webp';
            $mime = 'image/webp';
        } elseif ($sourceMime === 'image/png') {
            $pngCompression = (int) round((100 - $quality) * 9 / 100);
            $ok = @imagepng($image, null, max(0, min(9, $pngCompression)));
            $extension = 'png';
            $mime = 'image/png';
        } else {
            $ok = @imagejpeg($image, null, $quality);
            $extension = 'jpg';
            $mime = 'image/jpeg';
        }
        $encoded = ob_get_clean();
        imagedestroy($image);

        if (! $ok || ! is_string($encoded) || $encoded === '') {
            return null;
        }

        return [
            'contents' => $encoded,
            'extension' => $extension,
            'mime' => $mime,
        ];
    }

    private function applyExifOrientation(\GdImage $image, string $realPath): \GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($realPath);
        $orientation = (int) ($exif['Orientation'] ?? 1);

        return match ($orientation) {
            3 => imagerotate($image, 180, 0) ?: $image,
            6 => imagerotate($image, -90, 0) ?: $image,
            8 => imagerotate($image, 90, 0) ?: $image,
            default => $image,
        };
    }
}
