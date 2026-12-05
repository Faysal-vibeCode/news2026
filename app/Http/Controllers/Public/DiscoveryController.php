<?php

namespace App\Http\Controllers\Public;

use App\Enums\ArticleContentType;
use App\Enums\PageStatus;
use App\Enums\VerificationStatus;
use App\Models\ArticleTranslation;
use App\Models\CategoryTranslation;
use App\Models\PageTranslation;
use App\Services\LocaleResolverService;
use App\Services\SiteConfigurationService;
use App\Support\PublicNavigation;
use App\Support\PublicUrl;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use XMLWriter;

final class DiscoveryController
{
    private const CHUNK = 1000;

    private const SITEMAP_NAMESPACE = 'http://www.sitemaps.org/schemas/sitemap/0.9';

    public function robots(): Response
    {
        $lines = ['User-agent: *', 'Disallow: /admin', 'Disallow: /api/'];
        if (app()->isProduction() && str_starts_with((string) PublicUrl::origin(), 'https://')) {
            $lines[] = 'Sitemap: '.PublicUrl::origin().route('seo.sitemap', [], false);
        }

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }

    public function index(LocaleResolverService $locales): Response
    {
        abort_unless(PublicUrl::origin(), 404);

        return $this->xml('sitemapindex', self::SITEMAP_NAMESPACE, function (XMLWriter $xml) use ($locales): void {
            foreach ($locales->activeLocales() as $locale) {
                foreach (['articles', 'categories', 'pages'] as $type) {
                    $count = $this->entries($type, $locale->code)->count();
                    for ($page = 1; $page <= (int) ceil($count / self::CHUNK); $page++) {
                        $xml->startElement('sitemap');
                        $xml->writeElement('loc', PublicUrl::origin().route('seo.sitemap.part', ['locale' => $locale->code, 'type' => $type, 'chunk' => $page], false));
                        $xml->endElement();
                    }
                }
            }
        });
    }

    public function part(string $locale, string $type, int $chunk, LocaleResolverService $locales): Response
    {
        $active = $locales->activeLocales();
        $default = ($active->firstWhere('is_default', true) ?? $active->first())?->code;
        abort_unless(PublicUrl::origin() && $default && $active->contains('code', $locale) && $chunk > 0, 404);
        $query = $this->entries($type, $locale);
        abort_if(($chunk - 1) * self::CHUNK >= $query->count(), 404);
        $entries = $query->orderBy('id')->forPage($chunk, self::CHUNK)->get();

        return $this->xml('urlset', self::SITEMAP_NAMESPACE, function (XMLWriter $xml) use ($entries, $locale, $default): void {
            foreach ($entries as $entry) {
                $url = $this->entryUrl($entry, $locale, $default);
                if ($url === null) {
                    continue;
                }
                $xml->startElement('url');
                $xml->writeElement('loc', $url);
                if ($entry instanceof ArticleTranslation) {
                    $updated = $entry->article->significantCorrectionAt() ?? $entry->article->published_at;
                    $xml->writeElement('lastmod', $updated->toAtomString());
                }
                $xml->endElement();
            }
        });
    }

    public function feed(Request $request, SiteConfigurationService $site, LocaleResolverService $locales): Response
    {
        abort_unless(PublicUrl::origin(), 404);
        $locale = $request->attributes->get('resolved_locale')['code'];
        $default = $locales->resolve()['code'];
        $settings = $site->getPublicBundle($locale)['settings'];
        $entries = $this->entries('articles', $locale)
            ->withAggregate('article as publication_time', 'published_at')->orderByDesc('publication_time')->orderByDesc('id')->limit(50)->get();

        return $this->xml('rss', null, function (XMLWriter $xml) use ($entries, $locale, $default, $settings): void {
            $xml->writeAttribute('version', '2.0');
            $xml->startElement('channel');
            $xml->writeElement('title', $this->xmlText($settings['site.brand_name'] ?? config('app.name')));
            $xml->writeElement('link', PublicUrl::route('home', [], $locale, $default));
            $xml->writeElement('description', $this->xmlText($settings['site.default_meta_description'] ?? 'Recent published articles'));
            $xml->writeElement('language', $locale);
            foreach ($entries as $entry) {
                $url = $this->entryUrl($entry, $locale, $default);
                if ($url === null) {
                    continue;
                }
                $xml->startElement('item');
                $xml->writeElement('title', $this->xmlText($entry->headline));
                $xml->writeElement('link', $url);
                $xml->writeElement('guid', $url);
                $xml->writeElement('pubDate', $entry->article->published_at->toRssString());
                if ($entry->summary) {
                    $xml->writeElement('description', $this->xmlText(strip_tags(str_replace(['<br>', '</p>'], ' ', $entry->summary))));
                }
                $xml->endElement();
            }
            $xml->endElement();
        }, 'application/rss+xml');
    }

    private function entries(string $type, string $locale): Builder
    {
        return match ($type) {
            'articles' => ArticleTranslation::query()->select(['id', 'article_id', 'slug', 'headline', 'summary', 'canonical_url'])
                ->where('locale', $locale)->where('verification_status', VerificationStatus::Verified)->where('robots_index', true)
                ->whereHas('article', fn (Builder $article) => $article->publiclyVisible())
                ->with(['article' => fn ($article) => $article->publiclyVisible()->select(['id', 'content_type', 'published_at', 'last_significant_corrected_at'])]),
            'categories' => CategoryTranslation::query()->select(['id', 'slug'])->where('locale', $locale)->where('is_active', true)
                ->whereHas('category', fn (Builder $category) => $category->where('is_active', true)),
            'pages' => PageTranslation::query()->select(['id', 'page_id', 'slug', 'canonical_url'])->where('locale', $locale)
                ->where(fn (Builder $page) => $page->whereNull('robots_directive')->orWhere('robots_directive', 'not like', '%noindex%'))
                ->whereHas('page', fn (Builder $page) => $page->where('status', PageStatus::Published)
                    ->where(fn (Builder $routes) => $routes->whereIn('route_key', array_diff(PublicNavigation::routeKeys(), ['search']))
                        ->orWhere('route_key', 'like', 'page.%')))
                ->with(['page' => fn ($page) => $page->where('status', PageStatus::Published)->select(['id', 'route_key'])]),
        };
    }

    private function entryUrl(ArticleTranslation|CategoryTranslation|PageTranslation $entry, string $locale, string $default): ?string
    {
        if (($entry instanceof ArticleTranslation && $entry->article === null)
            || ($entry instanceof PageTranslation && $entry->page === null)) {
            return null;
        }
        $url = match (true) {
            $entry instanceof ArticleTranslation => PublicUrl::route($entry->article->content_type === ArticleContentType::Blog ? 'blog.show' : 'news.show', ['slug' => $entry->slug], $locale, $default),
            $entry instanceof CategoryTranslation => PublicUrl::route('category.show', ['slug' => $entry->slug], $locale, $default),
            str_starts_with($entry->page->route_key, 'page.') => PublicUrl::route('pages.custom', ['slug' => $entry->slug], $locale, $default),
            default => PublicUrl::route(PublicNavigation::routeName($entry->page->route_key), [], $locale, $default),
        };

        return PublicUrl::canonical($url, $entry->canonical_url ?? null, $locale) === $url ? $url : null;
    }

    private function xmlText(string $value): string
    {
        return preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $value) ?? '';
    }

    private function xml(string $element, ?string $namespace, Closure $content, string $type = 'application/xml'): Response
    {
        $xml = XMLWriter::toMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElementNs(null, $element, $namespace);
        $content($xml);
        $xml->endElement();
        $xml->endDocument();

        return response($xml->outputMemory(), 200, [
            'Content-Type' => $type.'; charset=UTF-8',
            'Cache-Control' => 'no-store',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
