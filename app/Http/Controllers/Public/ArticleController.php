<?php

namespace App\Http\Controllers\Public;

use App\Enums\ArticleContentType;
use App\Http\Controllers\Controller;
use App\Services\Advertising\AdDelivery;
use App\Services\Advertising\AdEditorialReview;
use App\Services\LocalizedAlternates;
use App\Services\PublicContentRedirect;
use App\Services\PublicContentResolverService;
use App\Support\PublicArticlePresenter;
use App\Support\PublicSitePresenter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Public news and blog article pages.
 */
class ArticleController extends Controller
{
    public function news(string $slug, PublicContentResolverService $content): View|RedirectResponse
    {
        return $this->show($slug, ArticleContentType::News, $content);
    }

    public function blog(string $slug, PublicContentResolverService $content): View|RedirectResponse
    {
        return $this->show($slug, ArticleContentType::Blog, $content);
    }

    private function show(string $slug, ArticleContentType $type, PublicContentResolverService $content): View|RedirectResponse
    {
        $locale = app()->getLocale();
        $article = $content->findPublishedArticleBySlug($locale, $slug, $type);

        if ($article === null) {
            return app(PublicContentRedirect::class)->resolve($type->value, $slug);
        }

        $detail = PublicArticlePresenter::detail($article, $locale);
        $delivery = app(AdDelivery::class);
        if ($delivery->preferencesAvailable(request()) && $article->category?->is_active && $article->advertising_review_hash !== null
            && $detail['robots_index'] && $delivery->validChoice(request()->cookie(AdDelivery::COOKIE), 'allow')) {
            $review = app(AdEditorialReview::class);
            if ($review->sufficient($detail['body_html']) && hash_equals($article->advertising_review_hash, $review->fingerprint($article))) {
                request()->attributes->set('advertising.context', ['category' => $article->category_id, 'inline' => true]);
            }
        }
        $related = $content->relatedArticles($article, $locale)
            ->map(fn ($item) => PublicArticlePresenter::card($item, $locale))
            ->all();

        return view('frontend.articles.show', [
            'article' => $detail,
            'alternates' => $detail['robots_index'] && $detail['canonical'] === $detail['url']
                ? app(LocalizedAlternates::class)->article($article, $locale, $detail['canonical']) : [],
            'related' => $related,
            'showCategoryPills' => false,
            'meta' => PublicSitePresenter::document(
                $detail['seo_title'] ?? $detail['headline'],
                $detail['seo_description'] ?? $detail['summary'] ?? $detail['body_html'],
                $detail['canonical'],
                PublicSitePresenter::robots(null, $detail['robots_index'], false, $detail['large_image_preview']),
                'article',
                $detail['og_image'] ?? $detail['image_url'],
                $detail['og_title'],
                $detail['og_description'],
                $detail['og_image'] !== null ? $article->translations->first()->ogImage?->alt_text : $detail['image_alt'],
            ),
        ]);
    }
}
