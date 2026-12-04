<?php

namespace App\Services;

use App\Models\AdConfiguration;
use App\Models\Article;
use App\Models\ArticleRevision;
use App\Models\ArticleTranslation;
use App\Models\Media;
use App\Models\PageRevision;
use App\Models\PageSection;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;

class MediaUsageService
{
    public function references(Media $media): array
    {
        $id = (int) $media->id;
        $usage = [];
        foreach (Article::where('featured_media_id', $id)->get(['id']) as $row) {
            $usage[] = ['type' => 'article featured image', 'id' => $row->id];
        }
        foreach (ArticleTranslation::where('og_image_media_id', $id)->get(['article_id']) as $row) {
            $usage[] = ['type' => 'article social image', 'id' => $row->article_id];
        }
        foreach (DB::table('article_media')->where('media_id', $id)->get(['article_id']) as $row) {
            $usage[] = ['type' => 'article attachment', 'id' => $row->article_id];
        }
        foreach (Setting::where('value_type', 'media_id')->where('value', (string) $id)->get(['key']) as $row) {
            $usage[] = ['type' => 'setting', 'key' => $row->key];
        }
        foreach (AdConfiguration::where('creative_media_id', $id)->get(['id']) as $row) {
            $usage[] = ['type' => 'advertisement creative', 'id' => $row->id];
        }
        foreach ([ArticleRevision::class => 'snapshot_json', PageRevision::class => 'config_snapshot_json', PageSection::class => 'settings_json', AdConfiguration::class => 'safe_config_json', Setting::class => 'value'] as $model => $field) {
            // Bounded chunks: JSON ids may be numeric or strings in older snapshots.
            $model::query()->whereNotNull($field)->select(['id', $field])->chunkById(200, function ($rows) use (&$usage, $model, $field, $id): void {
                foreach ($rows as $row) {
                    $value = $row->{$field};
                    if (is_string($value)) {
                        $value = json_decode($value, true);
                    }
                    if ($this->contains($value, $id)) {
                        $usage[] = ['type' => class_basename($model), 'id' => $row->id];
                    }
                }
            });
        }

        return $usage;
    }

    private function contains(mixed $value, int $id, ?string $key = null): bool
    {
        if (! is_array($value)) {
            return $key !== null && (str_ends_with($key, 'media_id') || $key === 'media_ids') && is_numeric($value) && (int) $value === $id;
        }
        foreach ($value as $name => $child) {
            if ($this->contains($child, $id, is_string($name) ? $name : $key)) {
                return true;
            }
        }

        return false;
    }
}
