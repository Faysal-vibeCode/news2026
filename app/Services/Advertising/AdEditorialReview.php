<?php

namespace App\Services\Advertising;

use App\Models\Article;
use DOMDocument;
use DOMElement;

final class AdEditorialReview
{
    public function fingerprint(Article $article): string
    {
        $translations = $article->translations()->orderBy('locale')->get(['locale', 'headline', 'summary', 'body', 'robots_index']);

        return hash('sha256', json_encode([
            $article->current_revision_id, $article->category_id, $article->featured_media_id,
            $article->published_at?->toAtomString(), $translations->toArray(),
        ], JSON_THROW_ON_ERROR));
    }

    public function sufficient(string $html): bool
    {
        return mb_strlen(trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'))) >= 400;
    }

    public function inlineParts(string $html): ?array
    {
        $document = new DOMDocument('1.0', 'UTF-8');
        $document->loadHTML('<?xml encoding="UTF-8"><html><body>'.$html.'</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $body = $document->getElementsByTagName('body')->item(0);
        if ($body === null) {
            return null;
        }
        $first = $second = '';
        $paragraphs = 0;
        foreach ($body->childNodes as $node) {
            if ($paragraphs === 0) {
                $first .= $document->saveHtml($node);
            } else {
                $second .= $document->saveHtml($node);
            }
            if ($node instanceof DOMElement && $node->tagName === 'p' && mb_strlen(trim($node->textContent)) >= 80
                && $node->getElementsByTagName('a')->length === 0) {
                $paragraphs++;
            }
        }

        return $paragraphs >= 2 ? [$first, $second] : null;
    }
}
