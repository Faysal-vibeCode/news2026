<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\LocalizedAlternates;
use App\Services\PublicContentRedirect;
use App\Services\PublicContentResolverService;
use App\Support\PublicArticlePresenter;
use App\Support\PublicSitePresenter;
use App\Support\PublicUrl;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Public category listing.
 */
class CategoryController extends Controller
{
    public function index(PublicContentResolverService $content): View
    {
        $title = __('interface.categories');

        return view('frontend.categories.index', [
            'title' => $title,
            'categories' => $content->activeCategories(app()->getLocale()),
            'meta' => PublicSitePresenter::document(
                $title,
                __('categories.description'),
                PublicUrl::route('categories.index'),
                PublicSitePresenter::robots(null, null, false),
            ),
        ]);
    }

    public function show(string $slug, PublicContentResolverService $content): View|RedirectResponse
    {
        $locale = app()->getLocale();
        $category = $content->findActiveCategoryBySlug($locale, $slug);

        if ($category === null) {
            return app(PublicContentRedirect::class)->resolve('category', $slug);
        }

        $translation = $category->translations->first();
        $name = (string) ($translation->name ?? $category->default_name);
        $description = is_string($translation->description ?? null) ? trim($translation->description) : '';
        $articles = $content->paginatePublishedArticles($locale, 12, null, (int) $category->id);
        $activeSlug = (string) ($translation->slug ?? $category->slug);
        $canonical = PublicUrl::paginate($articles, PublicUrl::route('category.show', ['slug' => $activeSlug]));

        if ((request()->attributes->get('advertising.settings')['catalog_approved'] ?? false) && $articles->count() >= 3) {
            request()->attributes->set('advertising.context', ['category' => $category->id]);
        }

        return view('frontend.categories.show', [
            'categoryName' => $name,
            'alternates' => $translation !== null && $articles->currentPage() === 1
                ? app(LocalizedAlternates::class)->category($category, $locale, $canonical) : [],
            'categoryDescription' => $description !== '' ? $description : null,
            'activeSlug' => $activeSlug,
            'articles' => $articles,
            'cards' => collect($articles->items())->map(fn ($article) => PublicArticlePresenter::card($article, $locale))->all(),
            'categories' => $content->activeCategories($locale),
            'showCategoryPills' => true,
            'meta' => PublicSitePresenter::document(
                is_string($translation->seo_title ?? null) && trim($translation->seo_title) !== '' ? trim($translation->seo_title) : $name,
                is_string($translation->seo_description ?? null) ? $translation->seo_description : $description,
                $canonical,
                PublicSitePresenter::robots(null, null, false),
                page: $articles->currentPage(),
            ),
        ]);
    }
}
