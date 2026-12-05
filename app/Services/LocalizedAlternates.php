<?php

namespace App\Services;

use App\Models\Article;
use App\Models\Category;
use App\Support\CmsContent;
use App\Support\PublicUrl;

final class LocalizedAlternates
{
    public const LANGUAGES = ['en', 'bn'];

    public function __construct(private readonly LocaleResolverService $locales) {}

    /** @return array<string, string> */
    public function article(Article $article, string $currentLocale, string $canonical): array
    {
        if (! PublicUrl::sameOrigin($canonical) || ! in_array($currentLocale, self::LANGUAGES, true)) {
            return [];
        }

        $default = $this->locales->resolve()['code'];
        $urls = [];
        $translations = $article->translations()->indexable()->whereIn('locale', self::LANGUAGES)
            ->whereHas('localeConfig', fn ($locale) => $locale->where('is_active', true))
            ->get(['locale', 'slug', 'canonical_url']);
        foreach ($translations as $translation) {
            if (! CmsContent::isValidSlug($translation->slug)) {
                continue;
            }
            $url = PublicUrl::article($article->content_type, $translation->slug, $translation->locale, $default);
            if (PublicUrl::canonical($url, $translation->canonical_url, $translation->locale) === $url) {
                $urls[$translation->locale] = $url;
            }
        }

        return $this->reciprocal($urls, $currentLocale, $canonical);
    }

    /** @return array<string, string> */
    public function category(Category $category, string $currentLocale, string $canonical): array
    {
        if (! PublicUrl::sameOrigin($canonical) || ! in_array($currentLocale, self::LANGUAGES, true)) {
            return [];
        }

        $default = $this->locales->resolve()['code'];
        $urls = $category->translations()->where('is_active', true)->whereIn('locale', self::LANGUAGES)
            ->whereHas('localeConfig', fn ($locale) => $locale->where('is_active', true))
            ->get(['locale', 'slug'])
            ->filter(fn ($translation) => CmsContent::isValidSlug($translation->slug))
            ->mapWithKeys(fn ($translation) => [$translation->locale => PublicUrl::route('category.show', ['slug' => $translation->slug], $translation->locale, $default)])
            ->all();

        return $this->reciprocal($urls, $currentLocale, $canonical);
    }

    private function reciprocal(array $urls, string $currentLocale, string $canonical): array
    {
        if (count($urls) < 2 || ($urls[$currentLocale] ?? null) !== $canonical) {
            return [];
        }

        ksort($urls);

        return $urls;
    }
}
