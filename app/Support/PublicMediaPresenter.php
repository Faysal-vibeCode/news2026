<?php

namespace App\Support;

use App\Enums\MediaRightsStatus;
use App\Enums\MediaVisibility;
use App\Models\Media;
use App\Services\MediaObjectStorage;
use Illuminate\Support\Facades\Storage;

/**
 * Public image URLs only for cleared files on the public disk.
 */
final class PublicMediaPresenter
{
    public static function publicUrl(?Media $media): ?string
    {
        if ($media === null) {
            return null;
        }

        if ($media->visibility !== MediaVisibility::Public || $media->rights_status !== MediaRightsStatus::Cleared) {
            return null;
        }

        if (($media->processing_status ?? 'ready') !== 'ready') {
            return null;
        }
        if (is_array($media->variants_json) && ! empty($media->variants_json['files'])) {
            $manifest = $media->variants_json;
            $file = collect($manifest['files'])->first(fn ($file) => $file['width'] === $manifest['width'] && $file['format'] === $manifest['fallback']);

            return $file ? self::variantUrl($file) : null;
        }

        if ($media->disk !== 'public') {
            return null;
        }

        $key = (string) $media->storage_key;
        $mime = (string) $media->mime_type;

        if ($key === '' || str_contains($key, '..') || ! str_starts_with($mime, 'image/')) {
            return null;
        }

        if (! Storage::disk('public')->exists($key)) {
            return null;
        }

        return Storage::disk('public')->url($key);
    }

    public static function imageSet(?Media $media): array
    {
        $url = self::publicUrl($media);
        if (! $url) {
            return [];
        }
        $sets = [];
        foreach ($media->variants_json['files'] ?? [] as $file) {
            $variant = self::variantUrl($file);
            if ($variant && ($file['width'] ?? 0) > 0) {
                $sets[$file['format']][] = $variant.' '.(int) $file['width'].'w';
            }
        }

        return ['url' => $url, 'width' => $media->width, 'height' => $media->height, 'alt' => $media->alt_text ?? '', 'srcsets' => array_map(fn ($urls) => implode(', ', $urls), $sets), 'fallback' => $media->variants_json['fallback'] ?? null];
    }

    private static function variantUrl(array $file): ?string
    {
        if (($file['disk'] ?? null) !== config('media.public_disk') || ! app(MediaObjectStorage::class)->safeKey($file['key'] ?? '')) {
            return null;
        }
        $url = config('filesystems.disks.'.config('media.public_disk').'.url');
        if (! is_string($url) || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }
        if (! app(MediaObjectStorage::class)->localTest() && (parse_url($url, PHP_URL_SCHEME) !== 'https' || str_ends_with((string) parse_url($url, PHP_URL_HOST), '.r2.dev'))) {
            return null;
        }

        return rtrim($url, '/').'/'.implode('/', array_map('rawurlencode', explode('/', $file['key'])));
    }
}
