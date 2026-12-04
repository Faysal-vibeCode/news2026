<?php

namespace App\Services\Advertising;

use App\Enums\MediaRightsStatus;
use App\Enums\MediaVisibility;
use App\Models\Media;
use Illuminate\Validation\ValidationException;

final class AdRegistry
{
    public const PROVIDERS = ['direct' => 'Direct sponsorship', 'adsense' => 'Google AdSense'];

    public const PLACEMENTS = [
        'header_banner' => 'Top banner',
        'left_sidebar_banner' => 'Left sidebar',
        'right_sidebar_banner' => 'Right sidebar',
        'in_content_banner' => 'Inside articles',
        'footer_banner' => 'Bottom banner',
    ];

    public const PAGES = [
        'home' => 'Homepage',
        'category.show' => 'Category',
        'news.show' => 'News article',
        'blog.show' => 'Blog article',
    ];

    public const DEVICES = ['mobile', 'tablet', 'desktop'];

    public const PUBLISHER_PATTERN = '/\Aca-pub-[0-9]{16}\z/';

    public const UNIT_PATTERN = '/\A[0-9]{1,20}\z/';

    private const GOOGLE_SCRIPT = 'https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js';

    public function snippet(string $publisher, string $unit): string
    {
        return <<<HTML
<script async src="{$this->googleScript($publisher)}" crossorigin="anonymous"></script>
<ins class="adsbygoogle"
     style="display:block"
     data-ad-client="{$publisher}"
     data-ad-slot="{$unit}"
     data-ad-format="auto"
     data-full-width-responsive="true"></ins>
<script>
     (adsbygoogle = window.adsbygoogle || []).push({});
</script>
HTML;
    }

    public function import(string $snippet): array
    {
        preg_match('/data-ad-client="(ca-pub-[0-9]{16})"/', $snippet, $publisher);
        preg_match('/data-ad-slot="([0-9]{1,20})"/', $snippet, $unit);
        $collapse = static fn (string $value): string => preg_replace('/[ \t\r\n]+/', ' ', trim($value));
        // Equality to the trusted template rejects all extra elements, attributes and code.
        if (! isset($publisher[1], $unit[1]) || $collapse($snippet) !== $collapse($this->snippet($publisher[1], $unit[1]))) {
            throw ValidationException::withMessages(['snippet' => 'Use the supported responsive AdSense snippet exactly as issued, or enter the publisher and unit separately.']);
        }

        return ['publisher' => $publisher[1], 'unit' => $unit[1]];
    }

    public function safeDestination(mixed $url): bool
    {
        if (! is_string($url) || preg_match('/[\x00-\x20\x7f\\\\]/', $url) || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }
        $parts = parse_url($url);
        $host = strtolower($parts['host'] ?? '');

        return ($parts['scheme'] ?? '') === 'https'
            && ! isset($parts['user']) && ! isset($parts['pass']) && ! isset($parts['port'])
            && preg_match('/\A(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}\z/', $host) === 1
            && ! preg_match('/\.(?:local|localhost|internal|test|invalid|onion|home|lan)\z/', $host);
    }

    public function eligibleCreative(?Media $media): bool
    {
        return $media !== null
            && $media->visibility === MediaVisibility::Public
            && $media->rights_status === MediaRightsStatus::Cleared
            && $media->processing_status === 'ready'
            && in_array($media->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true)
            && $media->byte_size > 0 && $media->byte_size <= 2_000_000
            && $media->width >= 120 && $media->width <= 2400
            && $media->height >= 40 && $media->height <= 1400
            && trim((string) $media->alt_text) !== '';
    }

    private function googleScript(string $publisher): string
    {
        return self::GOOGLE_SCRIPT.'?client='.$publisher;
    }
}
