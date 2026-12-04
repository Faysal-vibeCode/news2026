<?php

namespace App\Services\Social;

use App\Enums\ArticleContentType;
use App\Models\Article;
use App\Models\Locale;
use App\Models\PublicationEvent;
use App\Models\SocialAccount;
use App\Support\PublicMediaPresenter;

final class SocialPayload
{
    public function __construct(private SocialTransport $http) {}

    public function article(PublicationEvent $event): ?Article
    {
        if ($event->event_type !== 'publish' || $event->event_key !== 'article:'.$event->article_id.':publish') {
            return null;
        }
        $article = Article::query()->publiclyVisible()->where('content_type', ArticleContentType::News)
            ->where('current_revision_id', $event->revision_id)->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->with(['currentRevision', 'featuredMedia'])->find($event->article_id);
        $revision = $article?->currentRevision;
        $snapshot = $revision?->snapshot_json ?? [];

        return $revision && $revision->article_id === $article->id && ($snapshot['status'] ?? '') === 'published'
            && ($snapshot['verification_status'] ?? '') === 'verified' && ! empty($snapshot['approval']['actor_id']) ? $article : null;
    }

    public function make(Article $article, SocialAccount $account, array $settings): array
    {
        $locale = $account->distribution_json['locale'] ?? '';
        if (! in_array($locale, $settings['locales'], true) || ! in_array($article->category_id, $settings['categories'], true)
            || ! Locale::where('code', $locale)->where('is_active', true)->exists()) {
            throw new SocialFailure('publication_scope_excluded');
        }
        $snapshot = $article->currentRevision->snapshot_json['translations'][$locale] ?? [];
        $translation = $article->translations()->where('locale', $locale)->where('verification_status', 'verified')->first();
        if (! $translation || $translation->slug !== ($snapshot['slug'] ?? null) || $translation->headline !== ($snapshot['headline'] ?? null)) {
            throw new SocialFailure('published_translation_mismatch');
        }
        $url = $this->http->origin().route('news.show', ['slug' => $translation->slug, 'locale' => $locale], false);
        $headline = $this->plain($translation->headline);
        if ($headline === '') {
            throw new SocialFailure('missing_public_headline');
        }
        $text = mb_strlen($headline) <= ($account->platform === 'x' ? 105 : 240) ? $headline : '';
        if ($account->platform !== 'x') {
            $summary = $this->plain($snapshot['summary'] ?? '');
            if ($summary !== '' && mb_strlen($summary) <= 340 && $summary !== $headline) {
                $text = trim($text."\n".$summary);
            }
        }

        $payload = ['text' => $text, 'headline' => $headline, 'url' => $url, 'locale' => $locale, 'authorization_version' => $account->authorization_version];
        if ($account->distribution_json['image'] ?? false) {
            $payload['image_url'] = $this->image($article, $account);
        }

        return $payload;
    }

    private function plain(string $text): string
    {
        $decoded = strip_tags(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $clean = preg_replace('~https?://\S+|[\x00-\x1f\x7f]~iu', ' ', $decoded);

        return trim(preg_replace('/\s+/u', ' ', $clean ?? '') ?? '');
    }

    private function image(Article $article, SocialAccount $account): string
    {
        $media = $article->featuredMedia;
        $url = $media ? PublicMediaPresenter::publicUrl($media) : null;
        $expected = $this->http->origin('media_origin');
        $manifest = $media?->variants_json ?? [];
        $file = collect($manifest['files'] ?? [])->first(fn ($file) => ($file['width'] ?? null) === ($manifest['width'] ?? null) && ($file['format'] ?? null) === ($manifest['fallback'] ?? null));
        $imageSize = $file['bytes'] ?? $file['byte_size'] ?? null;
        $imageWidth = (int) ($file['width'] ?? 0);
        $imageHeight = (int) ($file['height'] ?? 0);
        if ($account->platform !== 'telegram' || ! $url || ! str_starts_with($url, $expected.'/') || ! in_array($file['format'] ?? '', ['jpg', 'jpeg', 'png'], true)
            || ! is_int($imageSize) || $imageSize < 1 || $imageSize > 5000000 || min($imageWidth, $imageHeight) < 1
            || $imageWidth + $imageHeight > 10000 || max($imageWidth, $imageHeight) / min($imageWidth, $imageHeight) > 20
            || ! empty(parse_url($url, PHP_URL_QUERY)) || str_contains($url, '#')) {
            throw new SocialFailure('approved_public_image_unavailable');
        }

        return $url;
    }
}
