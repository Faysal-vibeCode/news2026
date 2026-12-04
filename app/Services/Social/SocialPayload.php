<?php

namespace App\Services\Social;

use App\Enums\ArticleContentType;
use App\Models\Article;
use App\Models\Locale;
use App\Models\PublicationEvent;
use App\Models\SocialAccount;
use App\Services\R2ConnectionService;
use App\Support\PublicMediaPresenter;

final class SocialPayload
{
    public function __construct(private SocialTransport $http, private SocialRegistry $registry) {}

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
        if ($this->registry->requiresImage($account->platform) || ($account->distribution_json['image'] ?? false)) {
            $payload += $this->image($article, $account);
        }
        if ($account->platform === 'threads' && (($payload['image_generated'] ?? false) || $article->is_ai_assisted)) {
            $payload['contains_generated_content'] = true;
        }

        return $payload;
    }

    private function plain(string $text): string
    {
        $decoded = strip_tags(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $clean = preg_replace('~https?://\S+|[\x00-\x1f\x7f]~iu', ' ', $decoded);

        return trim(preg_replace('/\s+/u', ' ', $clean ?? '') ?? '');
    }

    private function image(Article $article, SocialAccount $account): array
    {
        if (! $this->http->isolated() && app(R2ConnectionService::class)->status()['status'] !== 'CONNECTED — VERIFIED') {
            throw new SocialFailure('approved_public_storage_unverified');
        }
        $media = $article->featuredMedia;
        $url = $media ? PublicMediaPresenter::publicUrl($media) : null;
        $expected = $this->http->origin('media_origin');
        $manifest = $media?->variants_json ?? [];
        $file = collect($manifest['files'] ?? [])->first(fn ($file) => ($file['width'] ?? null) === ($manifest['width'] ?? null) && ($file['format'] ?? null) === ($manifest['fallback'] ?? null));
        $format = $file['format'] ?? null;
        $imageSize = $file['bytes'] ?? $file['byte_size'] ?? null;
        $imageWidth = (int) ($file['width'] ?? 0);
        $imageHeight = (int) ($file['height'] ?? 0);
        $maxBytes = match ($account->platform) {
            'facebook' => 10000000,
            'instagram', 'threads' => 8000000,
            default => 5000000,
        };
        if (! $this->registry->supportsImage($account->platform) || ! $url || ! str_starts_with($url, $expected.'/') || ! in_array($format, ['jpg', 'jpeg', 'png'], true)
            || ! is_int($imageSize) || $imageSize < 1 || $imageSize > $maxBytes || min($imageWidth, $imageHeight) < 1
            || $imageWidth + $imageHeight > 10000 || max($imageWidth, $imageHeight) / min($imageWidth, $imageHeight) > 20
            || ! empty(parse_url($url, PHP_URL_QUERY)) || str_contains($url, '#')) {
            throw new SocialFailure('approved_public_image_unavailable');
        }
        $ratio = $imageWidth / $imageHeight;
        if (in_array($account->platform, ['instagram', 'threads'], true)
            && (! in_array($format, ['jpg', 'jpeg'], true) || $ratio < 0.8 || $ratio > 1.91 || $imageWidth < 320)) {
            throw new SocialFailure('provider_image_constraints');
        }

        $credit = $this->plain($media->attribution ?? '');
        $alt = $this->plain($media->alt_text ?? '');

        $generated = ($manifest['origin'] ?? '') === 'ai_generated' || preg_match('/^AI[- ]generated\b/i', $media->rights_source ?? '') === 1;
        $asset = null;
        if ($account->platform === 'x') {
            if (! is_string($file['checksum'] ?? null) || ! preg_match('/^[a-f0-9]{64}$/D', $file['checksum'])) {
                throw new SocialFailure('approved_public_image_unavailable');
            }
            $asset = ['key' => $file['key'], 'checksum' => $file['checksum'], 'bytes' => $imageSize, 'mime' => $format === 'png' ? 'image/png' : 'image/jpeg'];
        }

        return array_filter([
            'image_url' => $url,
            'image_credit' => $credit !== '' ? 'Image credit: '.$credit : null,
            'image_alt' => $alt !== '' ? mb_substr($alt, 0, 255) : null,
            'image_generated' => $generated ? true : null,
            'image_asset' => $asset,
        ], fn ($value) => $value !== null);
    }
}
