<?php

namespace App\Services\Social;

final class SocialCaption
{
    public static function withLink(array $payload): string
    {
        return implode("\n\n", array_filter([
            $payload['text'], ($payload['image_generated'] ?? false) ? 'AI-generated image' : null, $payload['image_credit'] ?? null, $payload['url'],
        ], fn ($line) => is_string($line) && $line !== ''));
    }
}
