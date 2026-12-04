<?php

namespace App\Services\Research;

class DuplicateDetector
{
    private const PLACES = [
        'dhaka' => ['dhaka', 'ঢাকা', 'ঢাকায়', 'ঢাকায়', 'ঢাকার'],
        'sylhet' => ['sylhet', 'সিলেট', 'সিলেটে', 'সিলেটের'],
        'chattogram' => ['chattogram', 'chittagong', 'চট্টগ্রাম', 'চট্টগ্রামে', 'চট্টগ্রামের'],
        'rajshahi' => ['rajshahi', 'রাজশাহী', 'রাজশাহীতে'],
        'khulna' => ['khulna', 'খুলনা', 'খুলনায়', 'খুলনায়'],
    ];

    private const TOPICS = [
        'school' => ['school', 'schools', 'classroom', 'classrooms', 'learning facilities', 'বিদ্যালয়', 'বিদ্যালয়', 'স্কুল', 'শ্রেণিকক্ষ'],
        'library' => ['library', 'libraries', 'গ্রন্থাগার', 'পাঠাগার', 'লাইব্রেরি'],
        'bridge' => ['bridge', 'bridges', 'সেতু', 'সেতুর'],
        'hospital' => ['hospital', 'hospitals', 'হাসপাতাল', 'হাসপাতালের'],
        'road' => ['road', 'roads', 'সড়ক', 'সড়ক', 'রাস্তা'],
    ];

    private const ACTIONS = [
        'open' => ['open', 'opens', 'opened', 'opening', 'launches', 'launched', 'inaugurates', 'inaugurated', 'inauguration', 'became operational', 'began operating', 'begins operating', 'উদ্বোধন', 'চালু', 'খুলেছে'],
        'repair' => ['repair', 'repairs', 'repaired', 'renovation', 'মেরামত', 'সংস্কার'],
        'close' => ['close', 'closes', 'closed', 'closure', 'বন্ধ'],
        'announce' => ['announce', 'announced', 'announces', 'announcing', 'ঘোষণা', 'জানিয়েছে', 'জানিয়েছে'],
    ];

    private const STOP = ['the', 'a', 'an', 'is', 'was', 'were', 'to', 'in', 'on', 'of', 'and', 'for', 'at', 'by', 'has', 'have', 'this', 'that', 'new', 'synthetic', 'fixture', 'test', 'এবং', 'একটি'];

    public function articles(string $headline): array
    {
        return app(DuplicateCandidateIndex::class)->exactHeadline($headline);
    }

    private function plain(string $text): string
    {
        $text = preg_replace('#</(?:p|div|li|section|h[1-6])>|<br\s*/?>#i', ' ', $text) ?? $text;

        return trim(preg_replace('/[^\pL\pM\pN]+/u', ' ', mb_strtolower(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8'))) ?? '');
    }

    private function terms(string $text): array
    {
        return array_values(array_unique(array_diff(explode(' ', $text), self::STOP, [''])));
    }

    private function concepts(string $text, array $groups): array
    {
        $found = [];
        foreach ($groups as $concept => $aliases) {
            foreach ($aliases as $alias) {
                if (str_contains(' '.$text.' ', ' '.$alias.' ')) {
                    $found[] = $concept;
                    break;
                }
            }
        }

        return $found;
    }

    public function profile(array $story): array
    {
        $headline = $this->plain($story['headline'] ?? '');
        $body = $this->plain($story['body'] ?? '');
        $text = $headline.' '.mb_substr($body, 0, 4000);
        $places = $this->concepts($headline, self::PLACES) ?: $this->concepts($text, self::PLACES);
        $topics = $this->concepts($headline, self::TOPICS) ?: $this->concepts($text, self::TOPICS);
        $actions = $this->concepts($headline, self::ACTIONS) ?: $this->concepts($text, self::ACTIONS);
        $date = $story['event_date'] ?? null;
        $events = [];
        foreach ($topics as $topic) {
            foreach ($actions as $action) {
                $events[] = $topic.'|'.$action;
                foreach ($places as $place) {
                    $events[] = $topic.'|'.$action.'|'.$place;
                }
                if ($date) {
                    $events[] = $topic.'|'.$action.'|'.$date;
                }
            }
        }
        preg_match_all('/(?<!\pL)[A-Z][a-z]{2,}(?:\s+[A-Z][a-z]{2,})*/u', strip_tags(($story['headline'] ?? '').' '.mb_substr($story['body'] ?? '', 0, 2000)), $matches);
        $entities = array_values(array_unique(array_filter(array_map($this->plain(...), $matches[0]), fn ($name) => ! in_array($name, [...self::STOP, 'editorial', 'browser'], true))));
        $urls = array_values(array_unique(array_map(app(DuplicateCandidateIndex::class)->normalizeUrl(...), $story['source_urls'] ?? [])));
        $evidence = [];
        foreach ($story['evidence'] ?? [] as $excerpt) {
            $normalized = $this->plain($excerpt);
            if (mb_strlen($normalized) >= 40) {
                $evidence[] = hash('sha256', $normalized);
            }
        }

        return [
            'exact' => hash('sha256', $headline.'|'.$body),
            'headline_hash' => app(FeedParser::class)->storyHash($story['headline'] ?? ''),
            'headline_terms' => $this->terms($headline),
            'body_terms' => $this->terms(mb_substr($body, 0, 10000)),
            'event_keys' => array_values(array_unique($events)),
            'topics' => $topics,
            'actions' => $actions,
            'places' => $places,
            'capital' => str_contains(' '.$headline.' ', ' capital '),
            'entities' => $entities,
            'urls' => $urls,
            'evidence' => array_values(array_unique($evidence)),
            'date' => $date,
            'locale' => $story['locale'] ?? '',
            'headline' => $headline,
        ];
    }

    private function similarity(array $a, array $b): float
    {
        $union = array_unique(array_merge($a, $b));

        return $union ? count(array_intersect($a, $b)) / count($union) : 0;
    }

    public function compare(array $a, array $b): array
    {
        return $this->classify($this->profile($a), $this->profile($b));
    }

    private function classify(array $a, array $b): array
    {
        $title = $this->similarity($a['headline_terms'], $b['headline_terms']);
        $body = $this->similarity($a['body_terms'], $b['body_terms']);
        $shared = array_values(array_intersect($a['urls'], $b['urls']));
        $sharedEvidence = (bool) array_intersect($a['evidence'], $b['evidence']);
        $named = array_values(array_intersect($a['entities'], $b['entities']));
        $places = array_values(array_intersect($a['places'], $b['places']));
        $conflict = $a['places'] && $b['places'] && ! $places;
        $event = array_intersect($a['topics'], $b['topics']) && array_intersect($a['actions'], $b['actions']);
        $actionConflict = $a['actions'] && $b['actions'] && ! array_intersect($a['actions'], $b['actions']);
        $newDate = $a['date'] && $b['date'] && $a['date'] !== $b['date'];
        $sameDate = $a['date'] && $a['date'] === $b['date'];
        $newEvidence = array_diff($a['urls'], $b['urls']) || array_diff($b['urls'], $a['urls']);
        // "Capital" is a weak clue only when the topic and action match.
        $capital = ($a['capital'] && in_array('dhaka', $b['places'], true))
            || ($b['capital'] && in_array('dhaka', $a['places'], true));
        $eventMatch = $event && ($places || $shared || $sharedEvidence || $capital || ($sameDate && $named));
        $differentLanguage = $a['locale'] !== '' && $b['locale'] !== '' && $a['locale'] !== $b['locale'];

        [$classification, $reasons] = match (true) {
            $a['headline'] !== '' && $a['exact'] === $b['exact'] => ['exact_duplicate', ['normalized_headline_and_body_identical']],
            $conflict => ['distinct', ['conflicting_event_locations']],
            $newDate && $newEvidence && ($event || $title >= .35) && ($places || $named) => ['follow_up_candidate', ['different_event_date_and_new_evidence']],
            $newDate || $actionConflict => ['distinct', ['different_event_date_or_action']],
            $differentLanguage && ($eventMatch || $shared || $sharedEvidence) => ['translation_candidate', ['cross_language_event_or_evidence_match']],
            $eventMatch => ['near_duplicate', ['shared_event_concepts_and_context']],
            $title >= .72 || $title >= .4 && ($shared || $sharedEvidence || $named) || $body >= .72 && ($shared || $sharedEvidence || $named) => ['near_duplicate', ['bounded_lexical_similarity_with_event_clues']],
            default => ['distinct', []],
        };

        return [
            'classification' => $classification,
            'headline_similarity' => round($title, 3),
            'body_similarity' => round($body, 3),
            'shared_source_urls' => $shared,
            'shared_evidence' => $sharedEvidence,
            'shared_entity_candidates' => $named,
            'shared_location_candidates' => $places,
            'reasons' => $reasons,
            'limitation' => 'Bounded event and lexical signals require editorial comparison.',
        ];
    }

    public function inspect(array $copy, ?int $exclude = null): array
    {
        $index = app(DuplicateCandidateIndex::class);
        $profiles = [];
        foreach ($copy['translations'] as $locale => $translation) {
            $profiles[] = $this->profile($translation + [
                'locale' => $locale,
                'event_date' => $copy['article']['event_date'] ?? $copy['editorial_context']['event_date'] ?? null,
                'source_urls' => array_column($copy['sources'] ?? [], 'url'),
                'evidence' => array_filter(array_column($copy['sources'] ?? [], 'evidence_excerpt')),
            ]);
        }

        $results = [];
        foreach ($index->find($profiles, $exclude) as $translation) {
            $other = $this->profile($index->story($translation, $translation->article));
            foreach ($profiles as $profile) {
                $comparison = $this->classify($profile, $other);
                if ($comparison['classification'] !== 'distinct') {
                    $results[] = ['article_id' => $translation->article_id, 'locale' => $translation->locale, 'headline' => $translation->headline, 'published' => $translation->article->published_at !== null] + $comparison;
                }
            }
        }

        usort($results, fn ($a, $b) => ($b['classification'] === 'exact_duplicate') <=> ($a['classification'] === 'exact_duplicate'));

        return array_slice(array_values(collect($results)->unique('article_id')->all()), 0, 20);
    }
}
