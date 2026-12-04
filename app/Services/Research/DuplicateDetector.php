<?php

namespace App\Services\Research;

use App\Models\ArticleTranslation;
use App\Services\Ai\GeneratedFactValidator;

class DuplicateDetector
{
    public function articles(string $headline): array
    {
        $hash = app(FeedParser::class)->storyHash($headline);

        return ArticleTranslation::latest('id')->limit(500)->get(['article_id', 'headline'])->filter(fn ($row) => app(FeedParser::class)->storyHash($row->headline) === $hash)->pluck('article_id')->unique()->values()->all();
    }

    public function similarity(string $a, string $b): float
    {
        $normalize = app(GeneratedFactValidator::class);
        $tokens = function ($text) use ($normalize) {
            $parts = explode(' ', $normalize->normalize($text));
            $synonyms = ['launches' => 'opens', 'launched' => 'opens', 'opened' => 'opens', 'inaugurates' => 'opens', 'announced' => 'announces', 'announcing' => 'announces', 'deaths' => 'casualties', 'killed' => 'casualties'];

            return array_values(array_unique(array_filter(array_map(fn ($p) => $synonyms[$p] ?? $p, $parts), fn ($p) => $p !== '' && ! in_array($p, ['the', 'a', 'an', 'is', 'was', 'were', 'to', 'in', 'on', 'of', 'and', 'for', 'at', 'by', 'has', 'have'], true))));
        };
        $left = $tokens($a);
        $right = $tokens($b);
        $union = array_unique(array_merge($left, $right));

        return $union ? count(array_intersect($left, $right)) / count($union) : 0;
    }

    public function compare(array $a, array $b): array
    {
        $normal = app(GeneratedFactValidator::class);
        $title = $this->similarity($a['headline'] ?? '', $b['headline'] ?? '');
        $body = $this->similarity($a['body'] ?? '', $b['body'] ?? '');
        $urls = function ($values) {
            return array_values(array_unique(array_map(function ($url) {
                try {
                    return app(SourceUrl::class)->normalize($url);
                } catch (\Throwable) {
                    return $url;
                }
            }, $values)));
        };
        $a['source_urls'] = $urls($a['source_urls'] ?? []);
        $b['source_urls'] = $urls($b['source_urls'] ?? []);
        $shared = array_values(array_intersect($a['source_urls'], $b['source_urls']));
        $entities = function ($text) {
            preg_match_all('/\b[A-Z][a-z]{2,}\b/u', strip_tags($text), $m);

            return array_diff(array_unique($m[0]), ['The', 'This', 'Synthetic', 'Fixture', 'Editorial', 'Browser', 'Test']);
        };
        $named = array_values(array_intersect($entities(($a['headline'] ?? '').' '.($a['body'] ?? '')), $entities(($b['headline'] ?? '').' '.($b['body'] ?? ''))));
        $newDate = ! empty($a['event_date']) && ! empty($b['event_date']) && $a['event_date'] !== $b['event_date'];
        $newEvidence = count(array_diff($a['source_urls'] ?? [], $b['source_urls'] ?? [])) > 0;
        $classification = 'distinct';
        $reasons = [];
        if ($normal->normalize($a['headline'] ?? '') === $normal->normalize($b['headline'] ?? '') && $normal->normalize($a['body'] ?? '') === $normal->normalize($b['body'] ?? '')) {
            $classification = 'exact_duplicate';
            $reasons[] = 'normalized_headline_and_body_identical';
        } elseif ($newDate && $newEvidence && ($title >= .35 || $named)) {
            $classification = 'follow_up_candidate';
            $reasons[] = 'different_event_date_and_new_evidence';
        } elseif (($a['locale'] ?? '') !== ($b['locale'] ?? '') && $shared && ! $newDate) {
            $classification = 'translation_candidate';
            $reasons[] = 'different_locale_with_shared_event_evidence';
        } elseif ($title >= .72 || $title >= .4 && ($shared || $named) || $body >= .72 && ($shared || $named)) {
            $classification = 'near_duplicate';
            $reasons[] = 'bounded_lexical_similarity_with_event_clues';
        }

        return ['classification' => $classification, 'headline_similarity' => round($title, 3), 'body_similarity' => round($body, 3), 'shared_source_urls' => $shared, 'shared_entity_candidates' => $named, 'reasons' => $reasons, 'limitation' => 'Explainable bounded heuristic, not universal semantic equivalence.'];
    }

    public function inspect(array $copy, ?int $exclude = null): array
    {
        $results = [];
        foreach (ArticleTranslation::with('article.sources')->when($exclude, fn ($q) => $q->where('article_id', '!=', $exclude))->latest('id')->limit(700)->get() as $existing) {
            foreach ($copy['translations'] as $locale => $translation) {
                $comparison = $this->compare(['headline' => $translation['headline'] ?? '', 'body' => $translation['body'] ?? '', 'locale' => $locale, 'source_urls' => array_column($copy['sources'] ?? [], 'url'), 'event_date' => $copy['article']['event_date'] ?? $copy['editorial_context']['event_date'] ?? null], ['headline' => $existing->headline, 'body' => $existing->body, 'locale' => $existing->locale, 'source_urls' => $existing->article->sources->pluck('url')->all(), 'event_date' => $existing->article->event_date?->toDateString()]);
                if ($comparison['classification'] !== 'distinct') {
                    $results[] = ['article_id' => $existing->article_id, 'locale' => $existing->locale, 'headline' => $existing->headline, 'published' => $existing->article->published_at !== null] + $comparison;
                }
            }
        }

        usort($results, fn ($a, $b) => ($b['classification'] === 'exact_duplicate') <=> ($a['classification'] === 'exact_duplicate'));

        return array_slice($results, 0, 20);
    }
}
