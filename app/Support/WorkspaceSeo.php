<?php

namespace App\Support;

use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class WorkspaceSeo
{
    public const MODES = ['meta' => 'SEO/meta', 'aeo' => 'AEO', 'geo' => 'GEO', 'sxo' => 'SXO'];

    public static function key(string $mode, string $path): string
    {
        return 'seo.workspace.'.$mode.'.'.hash('sha256', $path);
    }

    public static function path(string $path): ?string
    {
        if (! PublicUrl::safePath($path)) {
            return null;
        }

        $decoded = rawurldecode($path);

        return preg_match('~\A(?:/|/(?:all-news|latest-news|stories|categories|blog|faq|about|contact|editorial-policy|corrections|privacy-policy|terms)|/(?:news|category|pages|blog)/[^/?#\x00-\x20\x7f]+)\z~u', $decoded)
            ? implode('/', array_map(rawurlencode(...), explode('/', $decoded)))
            : null;
    }

    public static function code(?string $source): ?array
    {
        if ($source === null) {
            return [];
        }

        $source = trim($source);
        if (preg_match('~\A<script\s+type=(["\'])application/ld\+json\1\s*>(.*?)</script>\z~is', $source, $matches)) {
            $source = $matches[2];
        }
        $json = json_decode($source, true, 8);
        if (! is_array($json) || array_diff(array_keys($json), ['@context', '@type', 'name'])) {
            return null;
        }
        if (Validator::make($json, [
            '@context' => ['required', Rule::in(['https://schema.org'])],
            '@type' => ['required', Rule::in(['WebPage'])],
            'name' => CmsContent::plainRules(160, true),
        ])->fails()) {
            return null;
        }

        return Arr::only($json, ['name']);
    }

    public static function apply(Request $request, array $meta, array $settings): array
    {
        $page = ($request->query()['page'] ?? '1');
        $canonical = $meta['canonical'] ?? '';
        $path = self::path($request->getPathInfo());
        if ($path === null || $page !== '1' || self::path((string) parse_url($canonical, PHP_URL_PATH)) !== $path) {
            return [$meta, null];
        }

        $profiles = [];
        foreach (array_keys(self::MODES) as $mode) {
            $value = $settings[self::key($mode, $path)] ?? [];
            if (is_array($value) && isset($value['description'])) {
                $profiles[$mode] = $value;
            }
        }
        if ($profiles === []) {
            return [$meta, null];
        }

        $imageIds = array_values(array_unique(array_filter(array_column($profiles, 'banner_media_id'))));
        $media = $imageIds === [] ? collect() : Media::query()->whereKey($imageIds)->get()->keyBy('id');
        $meta['description'] = $profiles['meta']['description'] ?? ($meta['description'] ?? null);
        $meta['og_description'] = $profiles['sxo']['description'] ?? ($meta['og_description'] ?? null);
        $share = $media->get($profiles['sxo']['banner_media_id'] ?? $profiles['meta']['banner_media_id'] ?? null);
        if ($url = PublicUrl::image(PublicMediaPresenter::publicUrl($share))) {
            $meta['image'] = $url;
            $meta['image_alt'] = $share->alt_text;
        }

        $schema = ['@context' => 'https://schema.org', '@type' => 'WebPage', 'url' => $canonical];
        $schemaName = $profiles['aeo']['schema']['name'] ?? $profiles['geo']['schema']['name']
            ?? $profiles['meta']['schema']['name'] ?? $profiles['sxo']['schema']['name'] ?? null;
        if (! isset($profiles['aeo']) && ! isset($profiles['geo']) && $schemaName === null) {
            return [$meta, null];
        }

        $schema['name'] = $schemaName ?? ($meta['title'] ?? '');
        $schema['description'] = $profiles['geo']['description'] ?? $profiles['aeo']['description'] ?? ($meta['description'] ?? null);
        if (isset($profiles['aeo'])) {
            $schema['abstract'] = $profiles['aeo']['description'];
        }
        $schemaImage = $media->get($profiles['geo']['banner_media_id'] ?? $profiles['aeo']['banner_media_id'] ?? null);
        if ($url = PublicUrl::image(PublicMediaPresenter::publicUrl($schemaImage))) {
            $schema['image'] = $url;
        }

        return [$meta, json_encode(array_filter($schema), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)];
    }
}
