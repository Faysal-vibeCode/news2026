<?php

namespace App\Services\Research;

use App\Exceptions\AiOperationException;
use App\Models\Article;
use App\Models\ArticleTranslation;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class DuplicateCandidateIndex
{
    public const TABLE = 'article_duplicate_keys';

    public const KEY_LIMIT = 36;

    public const HITS = 24;

    public const CANDIDATES = 96;

    public function refresh(Article $article): void
    {
        $article->loadMissing('translations', 'sources');
        foreach ($article->translations as $translation) {
            $profile = app(DuplicateDetector::class)->profile($this->story($translation, $article));
            $rows = array_map(fn ($term) => ['term' => $term, 'translation_id' => $translation->id], $this->keys($profile));
            DB::table(self::TABLE)->where('translation_id', $translation->id)->delete();
            DB::table(self::TABLE)->insert($rows);
        }
    }

    public function story(ArticleTranslation $translation, Article $article): array
    {
        return [
            'headline' => $translation->headline,
            'body' => $translation->body,
            'locale' => $translation->locale,
            'event_date' => $article->event_date?->toDateString(),
            'source_urls' => $article->sources->pluck('url')->all(),
            'evidence' => $article->sources->pluck('evidence_excerpt')->filter()->all(),
        ];
    }

    public function exactHeadline(string $headline): array
    {
        return $this->hits($this->key('headline', app(FeedParser::class)->storyHash($headline)))->pluck('article_id')->unique()->values()->all();
    }

    public function find(array $profiles, ?int $exclude): Collection
    {
        $weights = [];
        foreach ($profiles as $profile) {
            foreach ($this->keys($profile) as $key) {
                $weights[$key] = match ($key[0]) {
                    'x' => 10000, 'h' => 100, 's', 'v' => 8, 'e' => 4, default => 1,
                };
            }
        }
        arsort($weights);
        $scores = [];
        foreach (array_slice($weights, 0, self::KEY_LIMIT * 2, true) as $key => $weight) {
            foreach ($this->hits($key, $exclude) as $row) {
                $id = $row->translation_id;
                $scores[$id] = ($scores[$id] ?? 0) + $weight;
            }
        }
        uksort($scores, fn ($a, $b) => ($scores[$b] <=> $scores[$a]) ?: ($a <=> $b));

        return ArticleTranslation::with('article.sources')->whereKey(array_slice(array_keys($scores), 0, self::CANDIDATES))->orderBy('id')->get();
    }

    private function hits(string $key, ?int $exclude = null): \Illuminate\Support\Collection
    {
        return DB::table(self::TABLE.' as candidate')
            ->join('article_translations as translation', 'translation.id', '=', 'candidate.translation_id')
            ->where('candidate.term', $key)
            ->when($exclude, fn ($query) => $query->where('translation.article_id', '!=', $exclude))
            ->orderBy('candidate.translation_id')
            ->limit(self::HITS)
            ->get(['candidate.translation_id', 'translation.article_id']);
    }

    private function keys(array $profile): array
    {
        $keys = [$this->key('exact', $profile['exact']), $this->key('headline', $profile['headline_hash'])];
        $groups = [
            'source' => array_slice($profile['urls'], 0, 5),
            'verbatim' => array_slice($profile['evidence'], 0, 5),
            'event' => array_slice($profile['event_keys'], 0, 8),
            'name' => array_slice($profile['entities'], 0, 4),
            'word' => array_merge($profile['headline_terms'], $profile['body_terms']),
        ];
        foreach ($groups as $kind => $values) {
            foreach ($values as $value) {
                $keys[] = $this->key($kind, $value);
                if (count($keys) >= self::KEY_LIMIT) {
                    break 2;
                }
            }
        }

        return array_values(array_unique($keys));
    }

    private function key(string $kind, string $value): string
    {
        return ($kind === 'exact' ? 'x' : $kind[0]).hash('sha256', $kind.'|'.$value);
    }

    public function normalizeUrl(string $url): string
    {
        try {
            return app(SourceUrl::class)->normalize($url);
        } catch (AiOperationException) {
            return $url;
        }
    }
}
