<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Input normalization and sanitization helpers preserving international Unicode text.
 */
final class InputSanitizer
{
    /**
     * Trim leading/trailing whitespace and convert blank strings to null.
     */
    public static function trimNullable(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '');

        return $trimmed === '' ? null : $trimmed;
    }

    /**
     * Normalize a BCP-47 style locale tag (e.g., "EN_us" -> "en-US", "bn" -> "bn").
     */
    public static function normalizeLocaleCode(?string $locale): ?string
    {
        $clean = self::trimNullable($locale);
        if ($clean === null) {
            return null;
        }

        $parts = preg_split('/[-_]/', $clean) ?: [];
        if ($parts === []) {
            return null;
        }

        $normalized = [];
        foreach ($parts as $index => $part) {
            if ($index === 0) {
                $normalized[] = strtolower($part);
            } elseif (strlen($part) === 2) {
                $normalized[] = strtoupper($part);
            } else {
                $normalized[] = ucfirst(strtolower($part));
            }
        }

        return implode('-', $normalized);
    }

    /**
     * Normalize mixed scalar/string booleans reliably.
     */
    public static function normalizeBoolean(mixed $value, bool $default = false): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        $filtered = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

        return $filtered ?? $default;
    }

    /**
     * Validate and normalize a public/navigation URL, blocking dangerous schemes and protocol-relative bypasses.
     */
    public static function normalizeSafeUrl(?string $url, bool $allowRelativePath = true, bool $httpsOnlyExternal = false): ?string
    {
        $clean = self::trimNullable($url);
        if ($clean === null) {
            return null;
        }

        if ($allowRelativePath && str_starts_with($clean, '/') && ! str_starts_with($clean, '//')) {
            return $clean;
        }

        $parts = parse_url($clean);
        if ($parts === false || empty($parts['scheme']) || empty($parts['host'])) {
            return null;
        }

        $scheme = strtolower($parts['scheme']);
        $allowedSchemes = $httpsOnlyExternal ? ['https'] : ['http', 'https'];

        if (! in_array($scheme, $allowedSchemes, true)) {
            return null;
        }

        return $clean;
    }

    /**
     * Create a URL slug while keeping Unicode fallback support when ASCII transliteration empties the string.
     */
    public static function prepareSlug(string $value, string $fallback = 'item'): string
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return $fallback;
        }

        $asciiSlug = Str::slug($trimmed);
        if ($asciiSlug !== '') {
            return $asciiSlug;
        }

        $unicodeSlug = preg_replace('/[^\p{L}\p{M}\p{N}]+/u', '-', mb_strtolower($trimmed, 'UTF-8')) ?? '';
        $unicodeSlug = trim($unicodeSlug, '-');

        return $unicodeSlug !== '' ? $unicodeSlug : $fallback;
    }

    /**
     * Strip dangerous tags, event attributes, and unsafe URI schemes from editorial rich text.
     */
    public static function sanitizeBasicRichText(?string $html): string
    {
        $clean = self::trimNullable($html);
        if ($clean === null) {
            return '';
        }

        // Rebuild a parsed tree: no input attribute survives except a validated link.
        $previous = libxml_use_internal_errors(true);
        try {
            $document = new \DOMDocument('1.0', 'UTF-8');
            $document->loadHTML('<?xml encoding="UTF-8"><html><body>'.$clean.'</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            $allowed = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 'h2', 'h3', 'h4', 'h5', 'ul', 'ol', 'li', 'blockquote', 'code', 'pre', 'a'];
            $drop = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'form', 'template', 'noscript'];
            $render = function (\DOMNode $node) use (&$render, $allowed, $drop): string {
                if ($node instanceof \DOMText) {
                    return htmlspecialchars($node->textContent, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                }
                if (! $node instanceof \DOMElement) {
                    return '';
                }
                $tag = strtolower($node->tagName);
                if (in_array($tag, $drop, true)) {
                    return '';
                }
                $inner = '';
                foreach ($node->childNodes as $child) {
                    $inner .= $render($child);
                }
                if (! in_array($tag, $allowed, true)) {
                    return $inner;
                }
                $attributes = '';
                if ($tag === 'a') {
                    $href = $node->getAttribute('href');
                    if (! preg_match('/[\x00-\x20\\\\]/', $href) && ($safe = self::normalizeSafeUrl($href)) !== null) {
                        $attributes = ' href="'.htmlspecialchars($safe, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'" rel="noopener noreferrer"';
                    }
                }

                return $tag === 'br' ? '<br>' : '<'.$tag.$attributes.'>'.$inner.'</'.$tag.'>';
            };
            $result = '';
            foreach ($document->getElementsByTagName('body')->item(0)?->childNodes ?? [] as $node) {
                $result .= $render($node);
            }

            return trim($result);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }
}
