<?php

namespace App\Services;

use App\Enums\ArticleContentType;
use App\Enums\PageStatus;
use App\Models\Article;
use App\Models\ArticleTranslation;
use App\Models\Category;
use App\Models\Page;
use App\Support\InputSanitizer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Published, verified, and already-live public content queries.
 */
class PublicContentResolverService
{
    /**
     * Paginate publicly visible articles for a locale.
     */
    public function paginatePublishedArticles(
        string $locale,
        int $perPage = 15,
        ?ArticleContentType $contentType = null,
        ?int $categoryId = null,
        bool $storiesOnly = false
    ): LengthAwarePaginator {
        return $this->listingQuery($locale, $contentType, $categoryId, $storiesOnly)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate($this->boundPerPage($perPage));
    }

    /**
     * Retrieve one publicly visible article by locale and slug.
     */
    public function findPublishedArticleBySlug(
        string $locale,
        string $slug,
        ?ArticleContentType $contentType = null
    ): ?Article {
        return Article::query()
            ->publiclyVisible()
            ->when($contentType !== null, function (Builder $query) use ($contentType): void {
                $query->where('content_type', $contentType);
            })
            ->whereHas('translations', function (Builder $query) use ($locale, $slug): void {
                $query->where('locale', $locale)->where('slug', $slug)->where('verification_status', 'verified');
            })
            ->with([
                'author:id,name',
                'category:id,slug,default_name,is_active',
                'category.translations' => function ($query) use ($locale): void {
                    $query->where('locale', $locale)
                        ->select(['id', 'category_id', 'locale', 'name', 'slug', 'description', 'is_active']);
                },
                'featuredMedia:id,disk,storage_key,visibility,alt_text,caption,attribution,width,height,rights_status,mime_type,variants_json,processing_status',
                'translations' => function ($query) use ($locale): void {
                    $query->where('locale', $locale)->with('ogImage');
                },
                'sources' => function ($query): void {
                    $query->where('verification_status', 'verified')->orderBy('id')->select(['id', 'article_id', 'url', 'publisher_name']);
                },
            ])
            ->first();
    }

    /**
     * Retrieve a published editable page by route_key. Enabled sections only.
     */
    public function findPublishedPageByRouteKey(string $routeKey, string $locale): ?Page
    {
        return Page::query()
            ->where('route_key', $routeKey)
            ->where('status', PageStatus::Published)
            ->whereHas('translations', fn ($q) => $q->where('locale', $locale))
            ->with([
                'translations' => function ($query) use ($locale): void {
                    $query->where('locale', $locale);
                },
                'sections' => function ($query) use ($locale): void {
                    $query->where('is_enabled', true)
                        ->whereIn('locale_scope', ['global', $locale])
                        ->orderBy('sort_order');
                },
            ])
            ->first();
    }

    public function findPublishedCustomPageBySlug(string $locale, string $slug): ?string
    {
        $routeKey = Page::query()->where('route_key', 'like', 'page.%')
            ->where('status', PageStatus::Published)
            ->whereHas('translations', fn ($query) => $query->where('locale', $locale)->where('slug', $slug))
            ->value('route_key');

        return is_string($routeKey) ? $routeKey : null;
    }

    /**
     * Published home page including disabled sections so chrome can hide them.
     */
    public function publishedHomePage(string $locale): ?Page
    {
        return Page::query()
            ->where('route_key', 'home')
            ->where('status', PageStatus::Published)
            ->whereHas('translations', fn ($q) => $q->where('locale', $locale))
            ->with([
                'translations' => function ($query) use ($locale): void {
                    $query->where('locale', $locale);
                },
                'sections' => function ($query) use ($locale): void {
                    $query->whereIn('locale_scope', ['global', $locale])
                        ->orderBy('sort_order');
                },
            ])
            ->first();
    }

    /**
     * Homepage section visibility and editable labels.
     *
     * @param  array<string, mixed>  $settings
     * @return array{page: ?Page, sections: array<string, array<string, mixed>>, search_label: string, search_placeholder: string, search_button: string}
     */
    public function homeChrome(string $locale, array $settings): array
    {
        $page = $this->publishedHomePage($locale);
        $keys = ['hero', 'categories', 'stories', 'news', 'latest-news', 'all-news'];
        $sections = [];

        foreach ($keys as $key) {
            $sections[$key] = [
                'visible' => true,
                'title' => null,
                'heading' => null,
                'supporting_text' => null,
                'see_all' => null,
            ];
        }

        if ($page !== null) {
            foreach ($page->sections as $section) {
                $key = (string) $section->section_key;
                if (! isset($sections[$key])) {
                    continue;
                }

                $json = is_array($section->settings_json) ? $section->settings_json : [];
                $sections[$key] = [
                    'visible' => (bool) $section->is_enabled,
                    'title' => $this->textValue($json['title'] ?? null),
                    'heading' => $this->textValue($json['heading'] ?? null),
                    'supporting_text' => $this->textValue($json['supporting_text'] ?? null),
                    'see_all' => $this->textValue($json['see_all'] ?? null),
                ];
            }
        }

        $sections['hero']['heading'] = $this->textValue($settings['site.hero_heading'] ?? null) ?? $sections['hero']['heading'];
        $sections['hero']['supporting_text'] = $this->textValue($settings['site.hero_supporting_text'] ?? null) ?? $sections['hero']['supporting_text'];

        $titleKeys = ['stories', 'news', 'latest-news', 'all-news'];
        $seeAllKeys = ['stories', 'latest-news', 'all-news'];
        foreach ($keys as $key) {
            $visibleKey = 'site.section.'.$key.'.visible';
            if (array_key_exists($visibleKey, $settings)) {
                $sections[$key]['visible'] = $this->explicitBool($settings[$visibleKey]);
            }

            $titleKey = 'site.section.'.$key.'.title';
            if (in_array($key, $titleKeys, true) && array_key_exists($titleKey, $settings)) {
                $title = $this->textValue($settings[$titleKey]);
                if ($title !== null) {
                    $sections[$key]['title'] = $title;
                }
            }

            $seeAllKey = 'site.section.'.$key.'.see_all';
            if (in_array($key, $seeAllKeys, true) && array_key_exists($seeAllKey, $settings)) {
                $sections[$key]['see_all'] = $this->textValue($settings[$seeAllKey]);
            }
        }

        return [
            'page' => $page,
            'sections' => $sections,
            'search_label' => $this->textValue($settings['site.search_label'] ?? null) ?? 'Search',
            'search_placeholder' => $this->textValue($settings['site.search_placeholder'] ?? null) ?? 'Search',
            'search_button' => $this->textValue($settings['site.search_button_label'] ?? null) ?? 'Search',
        ];
    }

    /**
     * @return Collection<int, Article>
     */
    public function stories(string $locale, int $limit = 12): Collection
    {
        return $this->listingQuery($locale, ArticleContentType::News, null, true)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function featuredNews(string $locale): ?Article
    {
        return $this->listingQuery($locale, ArticleContentType::News)
            ->where('is_featured', true)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * @return Collection<int, Article>
     */
    public function latestNews(string $locale, int $limit = 6): Collection
    {
        return $this->listingQuery($locale, ArticleContentType::News)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * Newest news grouped by active category. Bounded to 80 rows and 4 cards each.
     *
     * @return list<array{category: Category, articles: list<Article>}>
     */
    public function groupedLatestNews(string $locale, int $scan = 80, int $perCategory = 4): array
    {
        $articles = $this->listingQuery($locale, ArticleContentType::News)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit($scan)
            ->get();

        $groups = [];

        foreach ($articles as $article) {
            $category = $article->category;
            if ($category === null || ! $category->is_active) {
                continue;
            }

            $key = (int) $category->id;
            if (! isset($groups[$key])) {
                $groups[$key] = ['category' => $category, 'articles' => []];
            }

            if (count($groups[$key]['articles']) >= $perCategory) {
                continue;
            }

            $groups[$key]['articles'][] = $article;
        }

        return array_values($groups);
    }

    public function searchPublishedArticles(string $locale, string $term, int $perPage = 12): LengthAwarePaginator
    {
        $literal = strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']);
        $contains = '%'.$literal.'%';
        $headline = "article_translations.headline LIKE ? ESCAPE '!'";
        $summary = "article_translations.summary LIKE ? ESCAPE '!'";
        $category = "search_category.is_active = 1 AND search_label.is_active = 1 AND search_label.name LIKE ? ESCAPE '!'";
        $matches = ArticleTranslation::query()
            ->join('articles as search_articles', 'search_articles.id', '=', 'article_translations.article_id')
            ->leftJoin('categories as search_category', 'search_category.id', '=', 'search_articles.category_id')
            ->leftJoin('category_translations as search_label', function ($join) use ($locale) {
                $join->on('search_label.category_id', '=', 'search_category.id')->where('search_label.locale', $locale);
            })
            ->where('article_translations.locale', $locale)
            ->where('article_translations.verification_status', 'verified')
            ->where(fn ($query) => $query->whereRaw($headline, [$contains])
                ->orWhereRaw($summary, [$contains])
                ->orWhereRaw($category, [$contains]))
            ->select('article_translations.article_id')
            ->selectRaw(
                "CASE WHEN article_translations.headline = ? THEN 0 WHEN {$headline} THEN 1 WHEN {$headline} THEN 2 WHEN {$summary} THEN 3 ELSE 4 END AS relevance",
                [$term, $literal.'%', $contains, $contains]
            );

        return $this->listingQuery($locale)
            ->joinSub($matches, 'search_match', 'search_match.article_id', '=', 'articles.id')
            ->orderBy('search_match.relevance')
            ->orderByDesc('articles.published_at')
            ->orderByDesc('articles.id')
            ->paginate($this->boundPerPage($perPage));
    }

    public function findActiveCategoryBySlug(string $locale, string $slug): ?Category
    {
        return Category::query()
            ->active()
            ->whereDoesntHave('translations', fn ($q) => $q->where('locale', $locale)->where('is_active', false))
            ->where(function (Builder $query) use ($locale, $slug): void {
                $query->where('slug', $slug)
                    ->orWhereHas('translations', function (Builder $translations) use ($locale, $slug): void {
                        $translations->where('locale', $locale)
                            ->where('slug', $slug)
                            ->where('is_active', true);
                    });
            })
            ->with([
                'translations' => function ($query) use ($locale): void {
                    $query->where('locale', $locale)->where('is_active', true);
                },
            ])
            ->withExists(['translations as localized_slug_match' => fn ($query) => $query->where('locale', $locale)->where('slug', $slug)->where('is_active', true)])
            ->reorder('localized_slug_match', 'desc')->orderBy('sort_order')->orderBy('id')
            ->first();
    }

    /**
     * @return Collection<int, Article>
     */
    public function relatedArticles(Article $article, string $locale, int $limit = 4): Collection
    {
        if ($article->category_id === null) {
            return new Collection;
        }

        return $this->listingQuery($locale, $article->content_type, (int) $article->category_id)
            ->where('articles.id', '!=', $article->id)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * @return array{title: string, body_html: string, seo_title: ?string, seo_description: ?string, robots: ?string, canonical: ?string}
     */
    public function publishedPageHeading(Page $page, string $locale): array
    {
        $translation = $page->translations->firstWhere('locale', $locale);

        return [
            'title' => (string) ($translation->title ?? ''),
            'body_html' => InputSanitizer::sanitizeBasicRichText($translation->body_sanitized ?? ''),
            'seo_title' => $this->textValue($translation->seo_title ?? null),
            'seo_description' => $this->textValue($translation->seo_description ?? null),
            'robots' => $this->textValue($translation->robots_directive ?? null),
            'canonical' => InputSanitizer::normalizeSafeUrl($translation->canonical_url ?? null, false, false),
        ];
    }

    /**
     * @return Collection<int, Category>
     */
    public function activeCategories(string $locale): Collection
    {
        return Category::query()
            ->active()
            ->whereDoesntHave('translations', fn ($q) => $q->where('locale', $locale)->where('is_active', false))
            ->with([
                'translations' => function ($query) use ($locale): void {
                    $query->where('locale', $locale)
                        ->where('is_active', true);
                },
            ])
            ->get(['id', 'slug', 'default_name', 'sort_order', 'display_settings', 'is_active']);
    }

    private function listingQuery(
        string $locale,
        ?ArticleContentType $contentType = null,
        ?int $categoryId = null,
        bool $storiesOnly = false
    ): Builder {
        return Article::query()
            ->publiclyVisible()
            ->when($contentType !== null, function (Builder $query) use ($contentType): void {
                $query->where('content_type', $contentType);
            })
            ->when($categoryId !== null, function (Builder $query) use ($categoryId): void {
                $query->where('category_id', $categoryId);
            })
            ->when($storiesOnly, function (Builder $query): void {
                $query->where('is_story', true);
            })
            ->whereHas('translations', function (Builder $query) use ($locale): void {
                $query->where('locale', $locale)->where('verification_status', 'verified')->where('slug', 'not like', '%/%');
            })
            ->with($this->cardRelations($locale))
            ->select([
                'articles.id',
                'articles.author_id',
                'articles.category_id',
                'articles.featured_media_id',
                'articles.content_type',
                'articles.is_featured',
                'articles.is_story',
                'articles.is_ai_assisted',
                'articles.ai_disclosure_label',
                'articles.published_at',
                'articles.last_significant_corrected_at',
                'articles.correction_reason',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function cardRelations(string $locale): array
    {
        return [
            'author:id,name',
            'category:id,slug,default_name,is_active',
            'category.translations' => function ($query) use ($locale): void {
                $query->where('locale', $locale)
                    ->select(['id', 'category_id', 'locale', 'name', 'slug', 'is_active']);
            },
            'featuredMedia:id,disk,storage_key,visibility,alt_text,caption,attribution,width,height,rights_status,mime_type,variants_json,processing_status',
            'translations' => function ($query) use ($locale): void {
                $query->where('locale', $locale)
                    ->select([
                        'id',
                        'article_id',
                        'locale',
                        'slug',
                        'headline',
                        'summary',
                        'seo_title',
                        'seo_description',
                        'robots_index',
                        'published_snapshot_at',
                    ]);
            },
        ];
    }

    private function boundPerPage(int $perPage): int
    {
        return min(max($perPage, 1), 50);
    }

    private function textValue(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private function explicitBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value)) {
            return $value === 1;
        }

        if (is_string($value)) {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN);
        }

        return false;
    }
}
