<?php

namespace App\Http\Controllers\Public;

use App\Enums\ArticleContentType;
use App\Http\Controllers\Controller;
use App\Services\PublicContentResolverService;
use App\Support\PublicArticlePresenter;
use App\Support\PublicSitePresenter;
use App\Support\PublicUrl;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;

/**
 * Public article listing pages that are not the homepage.
 */
class ListingController extends Controller
{
    public function stories(PublicContentResolverService $content): View
    {
        return $this->render($content, 'stories', 'Stories', $content->paginatePublishedArticles(app()->getLocale(), 12, ArticleContentType::News, null, true));
    }

    public function latest(PublicContentResolverService $content): View
    {
        return $this->render($content, 'latest-news', 'Latest News', $content->paginatePublishedArticles(app()->getLocale(), 12, ArticleContentType::News));
    }

    public function allNews(PublicContentResolverService $content): View
    {
        return $this->render($content, 'all-news', 'All News', $content->paginatePublishedArticles(app()->getLocale(), 12, ArticleContentType::News));
    }

    public function blog(PublicContentResolverService $content): View
    {
        return $this->render($content, 'blog.index', 'Blog', $content->paginatePublishedArticles(app()->getLocale(), 12, ArticleContentType::Blog));
    }

    private function render(PublicContentResolverService $content, string $routeKey, string $fallback, LengthAwarePaginator $articles): View
    {
        $locale = app()->getLocale();
        $page = $content->findPublishedPageByRouteKey($routeKey, $locale);
        $headingData = $page !== null ? $content->publishedPageHeading($page, $locale) : null;
        $heading = is_array($headingData) && $headingData['title'] !== '' ? $headingData['title'] : $fallback;
        $url = PublicUrl::route((string) request()->route()->getName());
        $canonical = PublicUrl::paginate($articles, $url);

        return view('frontend.listings.index', [
            'heading' => $heading,
            'introHtml' => $headingData['body_html'] ?? '',
            'articles' => $articles,
            'cards' => collect($articles->items())->map(fn ($article) => PublicArticlePresenter::card($article, $locale))->all(),
            'categories' => $content->activeCategories($locale),
            'showCategoryPills' => true,
            'emptyMessage' => $page?->sections->firstWhere('section_key', 'content')?->settings_json['empty_message'] ?? 'No published articles are available.',
            'meta' => PublicSitePresenter::document(
                is_array($headingData) ? ($headingData['seo_title'] ?? $heading) : $heading,
                $headingData['seo_description'] ?? $headingData['body_html'] ?? null,
                $articles->currentPage() === 1 ? PublicUrl::canonical($canonical, $headingData['canonical'] ?? null) : $canonical,
                PublicSitePresenter::robots($headingData['robots'] ?? null, null, false),
                page: $articles->currentPage(),
            ),
        ]);
    }
}
