<?php

namespace App\Services;

use App\Enums\ArticleContentType;
use App\Support\PublicUrl;
use Illuminate\Http\RedirectResponse;

final class PublicContentRedirect
{
    public function __construct(
        private readonly SiteConfigurationService $config,
        private readonly PublicContentResolverService $content,
    ) {}

    public function resolve(string $section, string $slug): RedirectResponse
    {
        $locale = app()->getLocale();
        $source = '/'.$section.'/'.rawurlencode($slug);
        abort_unless(PublicUrl::safePath($source), 404);
        $redirect = $this->config->resolveActiveRedirect($locale, $source);
        $target = $redirect?->destination_path;
        abort_unless(is_string($target) && $redirect->old_path === $source
            && in_array($redirect->status_code, [301, 302, 307, 308], true)
            && PublicUrl::safePath($target) && $source !== $target
            && preg_match('~\A/'.preg_quote($section, '~').'/([^/]+)\z~D', $target, $parts), 404);

        $newSlug = rawurldecode($parts[1]);
        $route = $this->targetRoute($section, $newSlug, $locale);
        abort_unless($route !== null, 404);

        return redirect()->away(PublicUrl::route($route, ['slug' => $newSlug]), $redirect->status_code, ['Cache-Control' => 'private, no-store']);
    }

    public function mapping(string $source, string $target, string $locale, bool $active): ?array
    {
        $pattern = '~\A/(news|blog|category|pages)/([^/]+)\z~u';
        if (! PublicUrl::safePath($source) || ! PublicUrl::safePath($target)
            || ! preg_match($pattern, $source, $old) || ! preg_match($pattern, $target, $new) || $old[1] !== $new[1]) {
            return null;
        }

        $oldSlug = rawurldecode($old[2]);
        $newSlug = rawurldecode($new[2]);
        $oldPath = '/'.$old[1].'/'.rawurlencode($oldSlug);
        $newPath = '/'.$new[1].'/'.rawurlencode($newSlug);
        if ($oldSlug === $newSlug || strlen($oldPath) > 190 || strlen($newPath) > 500
            || ($active && $this->targetRoute($new[1], $newSlug, $locale) === null)) {
            return null;
        }

        return ['old_path' => $oldPath, 'destination_path' => $newPath];
    }

    private function targetRoute(string $section, string $slug, string $locale): ?string
    {
        return match ($section) {
            'news' => $this->content->findPublishedArticleBySlug($locale, $slug, ArticleContentType::News) ? 'news.show' : null,
            'blog' => $this->content->findPublishedArticleBySlug($locale, $slug, ArticleContentType::Blog) ? 'blog.show' : null,
            'category' => $this->content->findActiveCategoryBySlug($locale, $slug)?->translations->first()?->slug === $slug ? 'category.show' : null,
            'pages' => $this->content->findPublishedCustomPageBySlug($locale, $slug) !== null ? 'pages.custom' : null,
        };
    }
}
