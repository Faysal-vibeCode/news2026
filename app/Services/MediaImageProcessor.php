<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class MediaImageProcessor
{
    public const FORMATS = ['image/jpeg' => ['jpg', 'imagecreatefromjpeg', 'imagejpeg'], 'image/png' => ['png', 'imagecreatefrompng', 'imagepng'], 'image/webp' => ['webp', 'imagecreatefromwebp', 'imagewebp'], 'image/avif' => ['avif', 'imagecreatefromavif', 'imageavif']];

    public function capabilities(): array
    {
        $results = [];
        foreach (self::FORMATS as $mime => [$extension, $decoder, $encoder]) {
            $results[$extension] = ['decode' => function_exists($decoder), 'encode' => function_exists($encoder)];
        }

        return $results;
    }

    public function process(UploadedFile $file): array
    {
        $started = hrtime(true);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath());
        $format = self::FORMATS[$mime] ?? null;
        $filename = $file->getClientOriginalName();
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (! $file->isValid() || ! $format || ! function_exists($format[1]) || preg_match('/\.(?:php\d*|phtml|phar|html?|js|svg|exe|zip|sh|bat)(?:\.|$)/i', $filename)
            || ! in_array($extension, $mime === 'image/jpeg' ? ['jpg', 'jpeg'] : [$format[0]], true)) {
            $this->invalid('Upload a genuine JPEG, PNG, WebP or supported AVIF image with a matching filename extension.');
        }
        if ($file->getSize() > config('media.max_upload_kb') * 1024) {
            $this->invalid('The image exceeds the configured upload limit.');
        }
        $info = @getimagesize($file->getRealPath());
        if (! $info || ($info['mime'] ?? '') !== $mime) {
            $this->invalid('The image content could not be identified.');
        }
        [$width, $height] = $info;
        $phpLimit = ini_parse_quantity(ini_get('memory_limit'));
        $budget = min(config('media.processing_memory_mb') * 1048576, $phpLimit > 0 ? max(0, $phpLimit - memory_get_usage(true)) : PHP_INT_MAX);
        if ($width < 1 || $height < 1 || max($width, $height) > config('media.max_dimension') || $width * $height > config('media.max_pixels') || $width * $height * 12 + 32 * 1048576 > $budget) {
            $this->invalid('This image is too large to process safely. Resize it before uploading.');
        }
        try {
            $image = @($format[1])($file->getRealPath());
            if (! $image) {
                $this->invalid('The uploaded image cannot be decoded.');
            }
            if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
                $exif = @exif_read_data($file->getRealPath());
                $orientation = (int) ($exif['Orientation'] ?? 1);
                if (in_array($orientation, [2, 4, 5, 7], true)) {
                    imageflip($image, IMG_FLIP_HORIZONTAL);
                }
                $angle = match ($orientation) {
                    3,4 => 180, 5,6 => -90, 7,8 => 90, default => 0
                };
                if ($angle) {
                    $image = imagerotate($image, $angle, 0);
                }
            }
            $sourceWidth = imagesx($image);
            $sourceHeight = imagesy($image);
            $widths = array_values(array_unique(array_map(fn ($w) => min($w, $sourceWidth), config('media.widths'))));
            sort($widths);
            $files = [];
            // A re-encoded compatible fallback also strips executable payloads and EXIF/GPS.
            $fallback = $mime === 'image/jpeg' ? 'jpg' : 'png';
            foreach ($widths as $targetWidth) {
                $targetHeight = max(1, (int) round($sourceHeight * $targetWidth / $sourceWidth));
                $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
                imagealphablending($canvas, false);
                imagesavealpha($canvas, true);
                imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
                if (! imagecopyresampled($canvas, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $sourceWidth, $sourceHeight)) {
                    $this->invalid('Image resizing failed.');
                }
                $baseline = $this->encode($canvas, $fallback);
                $files[] = $this->entry($targetWidth, $targetHeight, $fallback, $baseline);
                foreach (['webp', 'avif'] as $modern) {
                    if (function_exists('image'.$modern)) {
                        $encoded = $this->encode($canvas, $modern);
                        if (strlen($encoded) < strlen($baseline)) {
                            $files[] = $this->entry($targetWidth, $targetHeight, $modern, $encoded);
                        }
                    }
                }
                unset($canvas);
            }
            unset($image);

            return ['origin' => 'manual_upload', 'files' => $files, 'width' => max($widths), 'height' => max(1, (int) round($sourceHeight * max($widths) / $sourceWidth)), 'fallback' => $fallback, 'input_bytes' => $file->getSize(), 'source_width' => $sourceWidth, 'source_height' => $sourceHeight, 'processing_ms' => round((hrtime(true) - $started) / 1000000, 2), 'peak_memory_bytes' => memory_get_peak_usage(true)];
        } catch (ValidationException $error) {
            throw $error;
        } catch (\Throwable) {
            $this->invalid('Image decoding or encoding failed. Upload a supported, undamaged image.');
        }
    }

    private function encode(\GdImage $image, string $extension): string
    {
        ob_start();
        try {
            $ok = match ($extension) {
                'jpg' => imagejpeg($image, null, config('media.jpeg_quality')),
                'png' => imagepng($image, null, 6),
                'webp' => imagewebp($image, null, config('media.webp_quality')),
                'avif' => imageavif($image, null, config('media.avif_quality'), 6),
            };
            $bytes = (string) ob_get_contents();
        } finally {
            ob_end_clean();
        }
        if (! $ok || ! @getimagesizefromstring($bytes)) {
            $this->invalid('The optimized output could not be validated.');
        }

        return $bytes;
    }

    private function entry(int $width, int $height, string $extension, string $bytes): array
    {
        return ['width' => $width, 'height' => $height, 'format' => $extension, 'mime' => $extension === 'jpg' ? 'image/jpeg' : 'image/'.$extension, 'bytes' => strlen($bytes), 'checksum' => hash('sha256', $bytes), 'content' => $bytes];
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
