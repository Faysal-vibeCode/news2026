<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\PublicContentResolverService;
use App\Support\PublicArticlePresenter;
use App\Support\PublicSitePresenter;
use Illuminate\Contracts\View\View;

/**
 * Public category listing.
 */
class CategoryController extends Controller
{
    public function show(string $slug, PublicContentResolverService $content): View
    {
        $locale = app()->getLocale();
        $category = $content->findActiveCategoryBySlug($locale, $slug);

        if ($category === null) {
            abort(404);
        }

        $translation = $category->translations->first();
        $name = (string) ($translation->name ?? $category->default_name);
        $description = is_string($translation->description ?? null) ? trim($translation->description) : '';
        $articles = $content->paginatePublishedArticles($locale, 12, null, (int) $category->id);

        if ((request()->attributes->get('advertising.settings')['catalog_approved'] ?? false) && $articles->count() >= 3) {
            request()->attributes->set('advertising.context', ['category' => $category->id]);
        }

        return view('frontend.categories.show', [
            'categoryName' => $name,
            'categoryDescription' => $description !== '' ? $description : null,
            'activeSlug' => (string) ($translation->slug ?? $category->slug),
            'articles' => $articles,
            'cards' => collect($articles->items())->map(fn($article) => PublicArticlePresenter::card($article, $locale))->all(),
            'categories' => $content->activeCategories($locale),
            'showCategoryPills' => true,
            'meta' => PublicSitePresenter::document(
                is_string($translation->seo_title ?? null) && trim($translation->seo_title) !== '' ? trim($translation->seo_title) : $name,
                is_string($translation->seo_description ?? null) ? $translation->seo_description : $description,
                url()->current(),
                PublicSitePresenter::robots(null, null, false)
            ),
        ]);
    }
}
