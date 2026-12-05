<?php

namespace App\Support;

use App\Enums\ArticleContentType;
use App\Models\Article;
use App\Models\ArticleTranslation;
use Illuminate\Support\Str;

/**
 * Presentation arrays for public article cards and detail pages.
 */
final class PublicArticlePresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function card(Article $article, string $locale, bool $priority = false): array
    {
        $translation = self::translation($article, $locale);
        $slug = (string) ($translation->slug ?? '');
        $category = $article->category;
        $categoryName = null;
        $categoryUrl = null;

        if ($category !== null && $category->is_active) {
            $categoryTranslation = $category->translations->first();
            $categoryName = (string) ($categoryTranslation->name ?? $category->default_name);
            $categorySlug = (string) ($categoryTranslation->slug ?? $category->slug);
            $categoryUrl = $categorySlug !== '' && $categoryTranslation?->is_active !== false
                ? PublicUrl::route('category.show', ['slug' => $categorySlug], $locale)
                : null;
        }

        $media = $article->featuredMedia;
        $imageSet = PublicMediaPresenter::imageSet($media);

        return [
            'headline' => (string) ($translation->headline ?? ''),
            'summary' => self::nullableText($translation->summary ?? null),
            'url' => PublicUrl::article($article->content_type, $slug, $locale),
            'published_at' => $article->published_at,
            'author' => self::nullableText($article->author?->name),
            'category_name' => $categoryName,
            'category_url' => $categoryUrl,
            'image_url' => $imageSet['url'] ?? null,
            'image_set' => $imageSet,
            'image_alt' => (string) ($media->alt_text ?? ''),
            'image_width' => $media?->width,
            'image_height' => $media?->height,
            'caption' => self::nullableText($media?->caption),
            'attribution' => self::nullableText($media?->attribution),
            'priority' => $priority,
            'variant' => 'card',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function detail(Article $article, string $locale): array
    {
        $card = self::card($article, $locale, true);
        $translation = self::translation($article, $locale);
        $body = InputSanitizer::sanitizeBasicRichText($translation->body ?? '');
        $sources = [];

        foreach ($article->sources as $source) {
            $publisher = self::nullableText($source->publisher_name ?? null);
            $url = PublicSource::url((string) $source->url);
            if ($url === null || $publisher === null) {
                continue;
            }

            $sources[] = [
                'publisher' => $publisher,
                'url' => $url,
            ];
        }

        $card['body_html'] = $body;
        $card['sources'] = $sources;
        $card['locale'] = $locale;
        $card['variant'] = 'featured';
        $card['seo_title'] = self::nullableText($translation->seo_title ?? null);
        $card['seo_description'] = self::nullableText($translation->seo_description ?? null);
        $card['canonical'] = PublicUrl::canonical($card['url'], $translation->canonical_url, $locale);
        $card['og_title'] = self::nullableText($translation->og_title ?? null);
        $card['og_description'] = self::nullableText($translation->og_description ?? null);
        $card['og_image'] = PublicMediaPresenter::publicUrl($translation->ogImage);
        $card['robots_index'] = (bool) ($translation->robots_index ?? true);
        $card['large_image_preview'] = config('seo.discover_large_images') === true
            && $article->content_type === ArticleContentType::News && $card['robots_index']
            && $card['canonical'] === $card['url'] && PublicUrl::origin() !== null
            && str_starts_with((string) PublicUrl::image($card['image_url']), 'https://')
            && in_array($article->featuredMedia?->mime_type, ['image/jpeg', 'image/png', 'image/webp', 'image/avif'], true)
            && $card['image_width'] >= 1200 && $card['image_width'] * $card['image_height'] > 300_000;
        $card['corrected_at'] = $article->significantCorrectionAt();
        $card['correction_reason'] = self::nullableText($article->correction_reason);
        $card['ai_disclosure'] = null;
        if ($article->is_ai_assisted) {
            $disclosure = self::nullableText($article->ai_disclosure_label);
            $card['ai_disclosure'] = $disclosure !== null && $disclosure !== Article::AI_DRAFT_DISCLOSURE
                ? $disclosure
                : __('interface.ai_disclosure', [], $locale);
        }
        $card['content_type'] = $article->content_type instanceof ArticleContentType
            ? $article->content_type->value
            : 'news';
        $card['json_ld'] = self::jsonLd($card, $article);
        if ($card['category_url'] !== null && PublicUrl::origin() !== null) {
            $card['breadcrumb_ld'] = self::encode([
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => $card['category_name'], 'item' => $card['category_url']],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => $card['headline'], 'item' => $card['canonical']],
                ],
            ]);
        }

        return $card;
    }

    /**
     * @param  array<string, mixed>  $card
     */
    public static function jsonLd(array $card, Article $article): string
    {
        $data = [
            '@context' => 'https://schema.org',
            '@type' => ($card['content_type'] ?? 'news') === 'blog' ? 'BlogPosting' : 'NewsArticle',
            'headline' => $card['headline'],
            'mainEntityOfPage' => $card['canonical'],
            'url' => $card['canonical'],
            'inLanguage' => $card['locale'],
            'datePublished' => optional($article->published_at)->toAtomString(),
        ];

        if (is_string($card['summary'] ?? null)) {
            $data['description'] = $card['summary'];
        }

        if (is_string($card['author'] ?? null)) {
            $data['author'] = ['@type' => 'Person', 'name' => $card['author']];
        }

        if ($card['category_url'] !== null && is_string($card['category_name'])) {
            $data['articleSection'] = $card['category_name'];
        }
        if ($card['sources'] !== []) {
            $data['citation'] = array_map(
                static fn (array $source): array => ['@type' => 'CreativeWork', 'url' => $source['url'], 'name' => $source['publisher']],
                $card['sources'],
            );
        }

        if (($image = PublicUrl::image($card['image_url'] ?? null)) !== null) {
            $data['image'] = [$image];
        }

        if ($card['corrected_at'] !== null) {
            $data['dateModified'] = $card['corrected_at']->toAtomString();
        }

        if (is_string($publisher = config('seo.publisher_name')) && trim($publisher) !== '') {
            $data['publisher'] = ['@type' => 'Organization', 'name' => trim($publisher)];
        }

        return self::encode($data);
    }

    private static function encode(array $data): string
    {
        return json_encode(
            $data,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );
    }

    public static function metaDescription(?string $text): ?string
    {
        $text = preg_replace('~</(?:p|div|li|h[1-6])\s*>|<br\s*/?>~i', ' ', (string) $text);
        $plain = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $text)) ?? '');
        if ($plain === '') {
            return null;
        }

        return Str::limit($plain, 160, '');
    }

    private static function translation(Article $article, string $locale): ArticleTranslation
    {
        $translation = $article->translations->firstWhere('locale', $locale) ?? $article->translations->first();

        return $translation ?? new ArticleTranslation;
    }

    private static function nullableText(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
