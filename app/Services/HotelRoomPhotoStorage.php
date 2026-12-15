<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class HotelRoomPhotoStorage
{
    /**
     * Store a room photo at up to 8K resolution with high encode quality.
     * Images already within the max edge are kept as original bytes when possible
     * to avoid re-encode loss.
     *
     * @return array{path: string, width: int|null, height: int|null, bytes: int|null}
     */
    public function store(UploadedFile $file, int $hotelId, int $roomId): array
    {
        $directory = 'hotel-rooms/'.$hotelId.'/'.$roomId;
        $maxEdge = max(1024, (int) config('hotel_booking_engine.photos.max_edge', 7680));
        $jpegQuality = $this->clamp((int) config('hotel_booking_engine.photos.jpeg_quality', 95), 80, 100);
        $webpQuality = $this->clamp((int) config('hotel_booking_engine.photos.webp_quality', 92), 80, 100);

        $processed = $this->processWithGd($file, $maxEdge, $jpegQuality, $webpQuality);

        if ($processed !== null) {
            $path = $directory.'/'.$processed['filename'];
            Storage::disk('public')->put($path, $processed['binary']);

            return [
                'path' => $path,
                'width' => $processed['width'],
                'height' => $processed['height'],
                'bytes' => strlen($processed['binary']),
            ];
        }

        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg');
        $filename = Str::uuid()->toString().'.'.$extension;
        $path = $file->storeAs($directory, $filename, 'public');

        return array_merge(['path' => $path], $this->probe($path));
    }

    /**
     * @return array{width: int|null, height: int|null, bytes: int|null}
     */
    public function probe(string $path): array
    {
        $disk = Storage::disk('public');
        if (! $disk->exists($path)) {
            return ['width' => null, 'height' => null, 'bytes' => null];
        }

        $full = $disk->path($path);
        $size = @getimagesize($full);

        return [
            'width' => is_array($size) ? ((int) $size[0] ?: null) : null,
            'height' => is_array($size) ? ((int) $size[1] ?: null) : null,
            'bytes' => @filesize($full) ?: null,
        ];
    }

    /**
     * @return array{filename: string, binary: string, width: int, height: int}|null
     */
    private function processWithGd(UploadedFile $file, int $maxEdge, int $jpegQuality, int $webpQuality): ?array
    {
        if (! extension_loaded('gd') || ! function_exists('imagecreatefromstring')) {
            return null;
        }

        $raw = @file_get_contents($file->getRealPath());
        if ($raw === false || $raw === '') {
            return null;
        }

        $image = @imagecreatefromstring($raw);
        if ($image === false) {
            return null;
        }

        $this->raiseMemoryLimitForImage($image);

        $orientation = $this->exifOrientation($file->getRealPath());
        $image = $this->applyExifOrientation($image, $orientation);
        $width = imagesx($image);
        $height = imagesy($image);

        if ($width < 1 || $height < 1) {
            imagedestroy($image);

            return null;
        }

        $longest = max($width, $height);
        $needsResize = $longest > $maxEdge;
        $extension = $this->preferredExtension($file);

        // Keep original bytes when already within the 8K budget and upright.
        if (! $needsResize && $orientation <= 1) {
            imagedestroy($image);

            return [
                'filename' => Str::uuid()->toString().'.'.$extension,
                'binary' => $raw,
                'width' => $width,
                'height' => $height,
            ];
        }

        if ($needsResize) {
            $scale = $maxEdge / $longest;
            $width = max(1, (int) round($width * $scale));
            $height = max(1, (int) round($height * $scale));

            $canvas = imagecreatetruecolor($width, $height);
            if ($canvas === false) {
                imagedestroy($image);

                return null;
            }

            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
            imagefilledrectangle($canvas, 0, 0, $width, $height, $transparent);
            imagealphablending($canvas, true);

            imagecopyresampled($canvas, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));
            imagedestroy($image);
            $image = $canvas;
        }

        $binary = $this->encode($image, $extension, $jpegQuality, $webpQuality);
        imagedestroy($image);

        if ($binary === null) {
            return null;
        }

        return [
            'filename' => Str::uuid()->toString().'.'.$extension,
            'binary' => $binary,
            'width' => $width,
            'height' => $height,
        ];
    }

    private function preferredExtension(UploadedFile $file): string
    {
        $mime = strtolower((string) $file->getMimeType());
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: '');

        return match (true) {
            str_contains($mime, 'webp'), $ext === 'webp' => 'webp',
            str_contains($mime, 'png'), $ext === 'png' => 'png',
            default => 'jpg',
        };
    }

    private function encode(\GdImage $image, string $extension, int $jpegQuality, int $webpQuality): ?string
    {
        ob_start();

        $ok = match ($extension) {
            'png' => imagepng($image, null, 6),
            'webp' => function_exists('imagewebp') ? imagewebp($image, null, $webpQuality) : false,
            default => imagejpeg($image, null, $jpegQuality),
        };

        $binary = ob_get_clean();

        if (! $ok || $binary === false || $binary === '') {
            return null;
        }

        return $binary;
    }

    private function exifOrientation(string $path): int
    {
        if (! function_exists('exif_read_data')) {
            return 1;
        }

        $exif = @exif_read_data($path);

        return (int) ($exif['Orientation'] ?? 1);
    }

    private function applyExifOrientation(\GdImage $image, int $orientation): \GdImage
    {
        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => null,
        };

        if ($rotated instanceof \GdImage) {
            imagedestroy($image);

            return $rotated;
        }

        return $image;
    }

    private function raiseMemoryLimitForImage(\GdImage $image): void
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $neededMb = (int) ceil(($width * $height * 4 * 3) / 1048576) + 128;
        $neededMb = max(256, min(1024, $neededMb));

        $current = ini_get('memory_limit');
        $currentBytes = $this->memoryToBytes($current);
        $neededBytes = $neededMb * 1048576;

        if ($currentBytes > 0 && $currentBytes < $neededBytes) {
            @ini_set('memory_limit', $neededMb.'M');
        }
    }

    private function memoryToBytes(string $value): int
    {
        $value = trim($value);
        if ($value === '' || $value === '-1') {
            return -1;
        }

        $unit = strtolower(substr($value, -1));
        $number = (float) $value;

        return (int) match ($unit) {
            'g' => $number * 1073741824,
            'm' => $number * 1048576,
            'k' => $number * 1024,
            default => $number,
        };
    }

    private function clamp(int $value, int $min, int $max): int
    {
        return max($min, min($max, $value));
    }
}
