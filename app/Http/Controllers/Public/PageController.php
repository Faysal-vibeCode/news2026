<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Services\PublicContentRedirect;
use App\Services\PublicContentResolverService;
use App\Support\PublicMediaPresenter;
use App\Support\PublicSitePresenter;
use App\Support\PublicUrl;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Published informational, editorial, and legal pages.
 */
class PageController extends Controller
{
    public function custom(Request $request, string $slug, PublicContentResolverService $content): View|RedirectResponse
    {
        $routeKey = $content->findPublishedCustomPageBySlug(app()->getLocale(), $slug);
        if ($routeKey === null) {
            return app(PublicContentRedirect::class)->resolve('pages', $slug);
        }
        $request->route()->setParameter('routeKey', $routeKey);

        return $this->show($request, $content);
    }

    public function show(Request $request, PublicContentResolverService $content): View
    {
        $routeKey = (string) $request->route('routeKey');
        $locale = app()->getLocale();
        $page = $content->findPublishedPageByRouteKey($routeKey, $locale);

        if ($page === null) {
            abort(404);
        }

        $heading = $content->publishedPageHeading($page, $locale);
        $faqItems = [];

        foreach ($page->sections as $section) {
            $items = $section->settings_json['items'] ?? null;
            if (! is_array($items)) {
                continue;
            }

            foreach ($items as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $question = is_string($item['question'] ?? null) ? trim($item['question']) : '';
                $answer = is_string($item['answer'] ?? null) ? trim($item['answer']) : '';
                if ($question === '' && $answer === '') {
                    continue;
                }

                $faqItems[] = ['question' => $question, 'answer' => $answer];
            }
        }

        $title = $heading['title'] !== '' ? $heading['title'] : $routeKey;
        $parameters = $request->routeIs('pages.custom') ? ['slug' => $page->translations->first()->slug] : [];
        $canonical = PublicUrl::canonical(PublicUrl::route($request->route()->getName(), $parameters), $heading['canonical']);

        return view('frontend.pages.show', [
            'pageTitle' => $title,
            'bodyHtml' => $heading['body_html'],
            'pageImage' => PublicMediaPresenter::imageSet(Media::find($page->sections->firstWhere('section_key', 'content')?->settings_json['media_id'] ?? null)),
            'faqItems' => $faqItems,
            'isContact' => $routeKey === 'contact',
            'showCategoryPills' => false,
            'meta' => PublicSitePresenter::document(
                $heading['seo_title'] ?? $title,
                $heading['seo_description'] ?? $heading['body_html'],
                $canonical,
                PublicSitePresenter::robots($heading['robots'], null, false)
            ),
        ]);
    }
}
