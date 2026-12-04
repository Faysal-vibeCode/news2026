<?php

namespace App\Services\Research;

use App\Models\ArticleTranslation;

class DuplicateDetector
{
    public function articles(string $headline): array
    {
        $hash = app(FeedParser::class)->storyHash($headline);

        return ArticleTranslation::latest('id')->limit(500)->get(['article_id', 'headline'])->filter(fn ($row) => app(FeedParser::class)->storyHash($row->headline) === $hash)->pluck('article_id')->unique()->values()->all();
    }
}
