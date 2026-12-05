<?php

namespace App\Services;

use App\Enums\ArticleContentType;
use App\Models\Media;
use App\Support\InputSanitizer;
use App\Support\PublicNavigation;
use App\Support\PublicSource;
use App\Support\PublicUrl;
use DOMDocument;
use DOMXPath;

final class EditorialContentQuality
{
    public function __construct(private readonly PublicContentResolverService $content) {}

    /** @return array<string, list<string>> */
    public function warnings(array $copy): array
    {
        $findings = [];
        $mediaId = $copy['article']['featured_media_id'] ?? null;
        if ($mediaId && trim((string) Media::query()->whereKey($mediaId)->value('alt_text')) === '') {
            $findings['Article'][] = 'Supply descriptive alternative text for the featured image.';
        }
        $sources = $copy['sources'] ?? [];
        if (count(array_filter($sources, fn ($source) => trim((string) ($source['publisher_name'] ?? '')) !== ''
            && PublicSource::url((string) ($source['url'] ?? '')) !== null)) !== count($sources) || $sources === []) {
            $findings['Article'][] = 'Check source attribution. Use actual publishers and public HTTPS references without credentials.';
        }

        foreach ($copy['translations'] as $locale => $translation) {
            $warnings = [];
            $headline = $this->plain($translation['headline'] ?? '');
            $summary = $this->plain($translation['summary'] ?? '');
            if ($headline === '' || $summary === '' || $summary === $headline) {
                $warnings[] = 'Use a clear headline and a summary that explains the verified development and its context.';
            }
            $body = InputSanitizer::sanitizeBasicRichText($translation['body'] ?? '');
            if ($body !== '') {
                $warnings = [...$warnings, ...$this->bodyWarnings($body, $locale)];
            }
            if ($warnings !== []) {
                $findings[$locale] = $warnings;
            }
        }

        return $findings;
    }

    private function bodyWarnings(string $body, string $locale): array
    {
        $document = new DOMDocument;
        $document->loadHTML('<?xml encoding="UTF-8"><html><body>'.$body.'</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);
        $warnings = [];
        $previous = 1;
        foreach ($xpath->query('//h2 | //h3 | //h4 | //h5') as $heading) {
            $level = (int) substr($heading->nodeName, 1);
            if ($level > $previous + 1) {
                $warnings[] = 'Check heading order. Choose the next heading level when opening a subsection.';
                break;
            }
            $previous = $level;
        }

        $links = [];
        $genericAnchor = false;
        foreach ($xpath->query('//a[@href]') as $anchor) {
            $label = $this->plain($anchor->textContent);
            $genericAnchor = $genericAnchor || in_array($label, ['', 'click here', 'here', 'read more'], true);
            $href = $anchor->getAttribute('href');
            if (str_starts_with($href, '/') || PublicUrl::sameOrigin($href)) {
                $links[$href] = true;
            }
        }
        if ($genericAnchor) {
            $warnings[] = 'Use descriptive link text so readers know where the link goes.';
        }
        if (count($links) > 20) {
            $warnings[] = 'Check the remaining internal links manually. The automated review checks the first 20 distinct targets.';
        }
        $defaultLocale = $links !== [] ? app(LocaleResolverService::class)->resolve()['code'] : $locale;
        foreach (array_slice(array_keys($links), 0, 20) as $href) {
            if (! $this->publicDestination($href, $locale, $defaultLocale)) {
                $warnings[] = 'An internal link has an unavailable destination or a different language. Check the link before publishing.';
                break;
            }
        }

        return $warnings;
    }

    private function publicDestination(string $href, string $locale, string $defaultLocale): bool
    {
        $path = parse_url($href, PHP_URL_PATH) ?: '/';
        if (! PublicUrl::safePath($path)) {
            return false;
        }
        parse_str((string) parse_url($href, PHP_URL_QUERY), $parameters);
        if (($parameters['locale'] ?? $defaultLocale) !== $locale) {
            return false;
        }
        if (preg_match('~\A/(news|blog|pages|category)/([^/]+)\z~', $path, $matches)) {
            [, $section, $slug] = $matches;
            $slug = rawurldecode($slug);

            return match ($section) {
                'pages' => $this->content->findPublishedCustomPageBySlug($locale, $slug) !== null,
                'category' => $this->content->findActiveCategoryBySlug($locale, $slug) !== null,
                default => $this->content->findPublishedArticleBySlug($locale, $slug, ArticleContentType::from($section)) !== null,
            };
        }
        foreach (PublicNavigation::routeKeys() as $key) {
            if (route(PublicNavigation::routeName($key), [], false) === $path) {
                return ! in_array($key, PublicNavigation::PAGE_ROUTE_KEYS, true)
                    || $this->content->findPublishedPageByRouteKey($key, $locale) !== null;
            }
        }

        return false;
    }

    private function plain(string $text): string
    {
        return mb_strtolower(trim(preg_replace('/[\p{Z}\s]+/u', ' ', strip_tags($text)) ?? ''));
    }
}
