<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\PublicContentResolverService;
use App\Support\PublicArticlePresenter;
use App\Support\PublicSitePresenter;
use App\Support\PublicUrl;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;

/**
 * Server-side published-content search. Invalid input stays on this page.
 */
class SearchController extends Controller
{
    public function index(Request $request, PublicContentResolverService $content): View|Response
    {
        $locale = app()->getLocale();
        $validator = Validator::make($request->query(), [
            'q' => ['nullable', 'string', 'max:120'],
            'page' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ]);

        $page = $content->findPublishedPageByRouteKey('search', $locale);
        $headingData = $page !== null ? $content->publishedPageHeading($page, $locale) : null;
        $heading = is_array($headingData) && $headingData['title'] !== '' ? $headingData['title'] : 'Search';

        $meta = PublicSitePresenter::document(
            is_array($headingData) ? ($headingData['seo_title'] ?? $heading) : $heading,
            is_array($headingData) ? $headingData['seo_description'] : null,
            PublicUrl::route('search.index'),
            PublicSitePresenter::robots(is_array($headingData) ? $headingData['robots'] : null, null, true)
        );

        $base = [
            'heading' => $heading,
            'introHtml' => $headingData['body_html'] ?? '',
            'searchPlaceholder' => $page?->sections->firstWhere('section_key', 'content')?->settings_json['search_placeholder'] ?? 'Search',
            'query' => '',
            'categories' => $content->activeCategories($locale),
            'showCategoryPills' => true,
            'meta' => $meta,
            'cards' => [],
            'articles' => null,
            'notice' => null,
            'errors' => $validator->errors(),
        ];

        if ($validator->fails()) {
            return response()->view('frontend.search.index', $base, 422);
        }

        $term = trim(preg_replace('/[\p{Z}\s]+/u', ' ', (string) $request->query('q', '')) ?? '');
        $base['query'] = $term;

        if ($term === '') {
            $base['notice'] = 'Enter a search term to find published articles.';

            return view('frontend.search.index', $base);
        }

        $articles = $content->searchPublishedArticles($locale, $term, 12);
        abort_if($articles->currentPage() > $articles->lastPage(), 404);
        [$path, $query] = array_pad(explode('?', PublicUrl::route('search.index'), 2), 2, '');
        parse_str($query, $parameters);
        $articles->withPath($path)->appends($parameters + ['q' => $term]);
        $base['articles'] = $articles;
        $base['cards'] = collect($articles->items())->map(fn ($article) => PublicArticlePresenter::card($article, $locale))->all();
        $base['notice'] = $articles->total() === 0 ? ($page?->sections->firstWhere('section_key', 'content')?->settings_json['empty_message'] ?? 'No published articles match your search.') : null;

        return view('frontend.search.index', $base);
    }
}
