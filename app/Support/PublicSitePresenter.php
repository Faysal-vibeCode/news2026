<?php

namespace App\Support;

use App\Models\Media;

/**
 * Public site chrome composed from the cached settings bundle.
 */
final class PublicSitePresenter
{
    /**
     * @param  array<string, mixed>  $bundle
     * @return array<string, mixed>
     */
    public function compose(array $bundle): array
    {
        $settings = is_array($bundle['settings'] ?? null) ? $bundle['settings'] : [];
        $brand = $this->text($settings['site.brand_name'] ?? null) ?? (string) config('app.name');
        $navigation = is_array($bundle['navigation'] ?? null) ? $bundle['navigation'] : [];
        $logoId = $this->mediaId($settings['site.logo_media_id'] ?? null);
        $faviconId = $this->mediaId($settings['site.favicon_media_id'] ?? null);
        $socialImageId = request()->routeIs('home') ? $this->mediaId($settings['site.default_social_media_id'] ?? null) : null;
        $mediaIds = array_values(array_unique(array_filter([$logoId, $faviconId, $socialImageId])));
        $media = $mediaIds === [] ? collect() : Media::query()->whereKey($mediaIds)
            ->get(['id', 'disk', 'storage_key', 'visibility', 'rights_status', 'processing_status', 'mime_type', 'variants_json', 'width', 'height', 'alt_text'])
            ->keyBy('id');
        $logo = PublicMediaPresenter::imageSet($media->get($logoId));
        $seen = [];
        $footer = $this->uniqueLinks($this->links($navigation['footer'] ?? []), $seen);
        $legal = $this->uniqueLinks($this->links($navigation['legal'] ?? []), $seen);
        $socialSeen = [];
        $social = $this->uniqueLinks(array_filter($this->links($navigation['social'] ?? []), fn ($link) => PublicSocialProfile::valid($link['href'])), $socialSeen);
        $feed = collect([...$footer, ...$legal])->firstWhere('route_key', 'rss');

        return [
            'brand' => $brand,
            'tagline' => $this->text($settings['site.tagline'] ?? null),
            'footer_description' => $this->text($settings['site.footer_description'] ?? null) ?? $this->text($settings['site.tagline'] ?? null),
            'logo_url' => $logo['url'] ?? null,
            'logo_set' => $logo,
            'favicon_url' => PublicMediaPresenter::publicUrl($media->get($faviconId)),
            'default_social_image' => PublicMediaPresenter::publicUrl($media->get($socialImageId)),
            'email' => $this->email($settings['site.public_email'] ?? null),
            'phone' => $this->phone($settings['site.public_phone'] ?? null),
            'address' => $this->text($settings['site.public_address'] ?? null),
            'copyright' => $this->text($settings['site.copyright_text'] ?? null) ?? '© '.now()->year.' '.$brand,
            'header_links' => $this->links($navigation['header'] ?? []),
            'footer_links' => $footer,
            'legal_links' => $legal,
            'social_links' => $social,
            'footer_feed' => $feed,
            'locales' => is_array($bundle['active_locales'] ?? null) ? $bundle['active_locales'] : [],
            'settings' => $settings,
        ];
    }

    public static function robots(?string $pageDirective, ?bool $articleIndex, bool $isSearch, bool $largeImagePreview = false): string
    {
        if (! app()->environment('production')) {
            return 'noindex, nofollow';
        }

        if ($isSearch) {
            return 'noindex, follow';
        }

        if ($articleIndex === false) {
            return 'noindex, follow';
        }

        if (is_string($pageDirective) && str_contains(strtolower($pageDirective), 'noindex')) {
            return $pageDirective;
        }

        return $largeImagePreview ? 'index, follow, max-image-preview:large' : 'index, follow';
    }

    /**
     * @return array{title: string, description: ?string, canonical: string, robots: string, og_type: string, image: ?string, image_alt: ?string, og_title: ?string, og_description: ?string}
     */
    public static function document(
        string $title,
        ?string $description,
        string $canonical,
        string $robots,
        string $ogType = 'website',
        ?string $image = null,
        ?string $ogTitle = null,
        ?string $ogDescription = null,
        ?string $imageAlt = null,
        int $page = 1,
    ): array {
        if ($page > 1) {
            $title .= ' · '.(app()->getLocale() === 'bn' ? 'পৃষ্ঠা ' : 'Page ').$page;
        }
        $publicImage = PublicUrl::image($image);

        return [
            'title' => self::formatTitle($title) ?? (string) config('app.name'),
            'description' => PublicArticlePresenter::metaDescription($description),
            'canonical' => PublicUrl::origin() !== null ? $canonical : '',
            'robots' => $robots,
            'og_type' => $ogType,
            'image' => $publicImage,
            'image_alt' => $publicImage !== null ? self::socialDescription($imageAlt) : null,
            'og_title' => self::formatTitle($ogTitle),
            'og_description' => self::socialDescription($ogDescription),
        ];
    }

    private static function formatTitle(?string $title): ?string
    {
        if ($title === null) {
            return null;
        }

        $appName = (string) config('app.name');
        $cleanTitle = trim($title);
        if ($cleanTitle === '') {
            return null;
        }

        return $cleanTitle === $appName ? $appName : $cleanTitle.' — '.$appName;
    }

    private static function socialDescription(?string $description): ?string
    {
        if ($description === null) {
            return null;
        }

        $stripped = trim((string) preg_replace('/\s+/u', ' ', strip_tags($description)));
        if ($stripped === '') {
            return null;
        }

        return mb_strlen($stripped) > 200 ? mb_substr($stripped, 0, 200) : $stripped;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array{label: string, href: string, external: bool, current: bool}>
     */
    private function links(mixed $items): array
    {
        if (! is_array($items)) {
            return [];
        }

        $links = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $href = PublicNavigation::resolveHref(
                is_string($item['route_key'] ?? null) ? $item['route_key'] : null,
                is_string($item['url'] ?? null) ? $item['url'] : null,
                is_string($item['page_slug'] ?? null) ? $item['page_slug'] : null
            );
            $label = $this->text($item['label'] ?? null);

            if ($href === null || $label === null) {
                continue;
            }

            $offsite = $this->isOffsite($href);
            $links[] = [
                'label' => $label,
                'href' => $href,
                'route_key' => $item['route_key'] ?? null,
                'external' => (bool) ($item['open_in_new_tab'] ?? false) || $offsite,
                'new_tab' => (bool) ($item['open_in_new_tab'] ?? false),
                'current' => ! $offsite && PublicNavigation::isCurrent($href),
            ];
        }

        return $links;
    }

    private function isOffsite(string $href): bool
    {
        return is_string(parse_url($href, PHP_URL_HOST)) && ! PublicUrl::sameOrigin($href);
    }

    private function uniqueLinks(array $links, array &$seen): array
    {
        $unique = [];
        foreach ($links as $link) {
            $href = $link['href'];
            if (isset($seen[$href])) {
                continue;
            }
            $seen[$href] = true;
            $unique[] = $link;
        }

        return $unique;
    }

    private function email(mixed $value): ?string
    {
        $text = $this->text($value);
        if ($text === null || filter_var($text, FILTER_VALIDATE_EMAIL) === false) {
            return null;
        }

        return $text;
    }

    private function mediaId(mixed $value): ?int
    {
        return is_numeric($value) && (int) $value > 0 ? (int) $value : null;
    }

    private function phone(mixed $value): ?string
    {
        $text = $this->text($value);
        if ($text === null) {
            return null;
        }

        return mb_strlen($text) > 40 ? mb_substr($text, 0, 40) : $text;
    }

    private function text(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
