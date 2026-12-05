<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Services\PublicContentResolverService;
use App\Support\PublicArticlePresenter;
use App\Support\PublicMediaPresenter;
use App\Support\PublicSitePresenter;
use App\Support\PublicUrl;
use Illuminate\Contracts\View\View;

/**
 * Database-driven public homepage.
 */
class HomeController extends Controller
{
    public function __invoke(PublicContentResolverService $content): View
    {
        $locale = app()->getLocale();
        $site = view()->shared('publicSite', []);
        $settings = is_array($site['settings'] ?? null) ? $site['settings'] : [];
        $chrome = $content->homeChrome($locale, $settings);
        $sections = $chrome['sections'];

        $stories = ($sections['stories']['visible'] ?? false)
            ? $content->stories($locale)->values()
            : collect();
        $featured = ($sections['news']['visible'] ?? false) ? $content->featuredNews($locale) : null;
        $latest = ($sections['latest-news']['visible'] ?? false) ? $content->latestNews($locale) : collect();
        $groups = ($sections['all-news']['visible'] ?? false) ? $content->groupedLatestNews($locale) : [];

        $priorityAssigned = $featured !== null;
        $storyCards = $stories->map(function ($article, int $index) use ($locale, $priorityAssigned) {
            return PublicArticlePresenter::card($article, $locale, ! $priorityAssigned && $index === 0);
        })->all();

        $page = $chrome['page'];
        $heading = $page !== null ? $content->publishedPageHeading($page, $locale) : null;
        $brand = is_string($site['brand'] ?? null) ? $site['brand'] : (string) config('app.name');
        $heroHeading = is_string($sections['hero']['heading'] ?? null) && trim($sections['hero']['heading']) !== ''
            ? $sections['hero']['heading']
            : $brand;
        $pageTitle = $this->filledText(is_array($heading) ? ($heading['seo_title'] ?? null) : null);
        $pageDescription = $this->filledText(is_array($heading) ? ($heading['seo_description'] ?? null) : null);
        $defaultTitle = $this->filledText($settings['site.default_meta_title'] ?? null);
        $defaultDescription = $this->filledText($settings['site.default_meta_description'] ?? null);
        $ownsPageSeo = $pageTitle !== null || $pageDescription !== null;
        $title = $pageTitle ?? $defaultTitle ?? $heroHeading;
        $description = $pageDescription ?? $defaultDescription ?? ($sections['hero']['supporting_text'] ?? null);

        if (request()->attributes->get('advertising.settings')['catalog_approved'] ?? false) {
            $articleCount = collect($groups)->flatMap(fn (array $group) => $group['articles'])
                ->concat($latest)->concat($stories)->push($featured)->filter()->unique('id')->count();
            if ($articleCount >= 3) {
                request()->attributes->set('advertising.context', []);
            }
        }

        return view('frontend.home', [
            'chrome' => $chrome,
            'categories' => ($sections['categories']['visible'] ?? false) ? $content->activeCategories($locale) : collect(),
            'storyCards' => $storyCards,
            'featured' => $featured ? PublicArticlePresenter::card($featured, $locale, true) : null,
            'latestCards' => $latest->map(fn ($article) => PublicArticlePresenter::card($article, $locale))->all(),
            'groups' => collect($groups)->map(function (array $group) use ($locale) {
                $translation = $group['category']->translations->first();

                return [
                    'name' => $translation?->name ?? $group['category']->default_name,
                    'url' => PublicUrl::route('category.show', ['slug' => $translation?->slug ?? $group['category']->slug]),
                    'cards' => collect($group['articles'])->map(fn ($article) => PublicArticlePresenter::card($article, $locale))->all(),
                ];
            })->all(),
            'meta' => PublicSitePresenter::document(
                $title,
                is_string($description) ? $description : null,
                PublicUrl::canonical(PublicUrl::route('home'), $heading['canonical'] ?? null),
                PublicSitePresenter::robots(is_array($heading) ? ($heading['robots'] ?? null) : null, null, false),
                'website',
                PublicMediaPresenter::publicUrl(Media::find($settings['site.default_social_media_id'] ?? null)),
                $ownsPageSeo ? null : $this->filledText($settings['site.social_share_title'] ?? null),
                $ownsPageSeo ? null : $this->filledText($settings['site.social_share_description'] ?? null)
            ),
            'showCategoryPills' => (bool) ($sections['categories']['visible'] ?? false),
        ]);
    }

    private function filledText(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
