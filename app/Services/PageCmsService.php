<?php

namespace App\Services;

use App\Enums\PageStatus;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Models\User;
use App\Support\CmsContent;
use App\Support\InputSanitizer;
use App\Support\ReservedRoutes;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PageCmsService
{
    public const EDITABLE_SYSTEM = ['home', 'stories', 'latest-news', 'all-news', 'search', 'blog.index'];

    public const TRANSLATION_FIELDS = ['locale', 'title', 'slug', 'body_sanitized', 'seo_title', 'seo_description', 'canonical_url', 'robots_directive', 'effective_at'];

    public function __construct(private readonly AuditLogService $audit, private readonly SiteConfigurationService $config) {}

    public function workingCopy(Page $page): array
    {
        $copy = $page->currentRevision?->config_snapshot_json;
        if (isset($copy['translations'])) {
            return $copy;
        }

        return ['translations' => $page->translations->mapWithKeys(fn ($t) => [$t->locale => Arr::only($t->attributesToArray(), self::TRANSLATION_FIELDS)])->all(), 'sections' => [], 'status' => $page->status?->value ?? 'draft'];
    }

    public function save(?Page $record, array $data, User $actor): Page
    {
        Gate::forUser($actor)->authorize('pages.manage');

        return DB::transaction(function () use ($record, $data, $actor) {
            $page = $record ? Page::whereKey($record->id)->lockForUpdate()->firstOrFail() : new Page;
            if ($page->exists) {
                Gate::forUser($actor)->authorize('update', $page);
                CmsContent::checkVersion($page, $data['revision_id']);
                $this->assertEditable($page);
            } else {
                if (empty($data['slug']) || mb_strlen($data['slug']) > 90 || ReservedRoutes::isReserved($data['slug']) || Page::whereIn('route_key', [$data['slug'], 'page.'.$data['slug']])->exists()) {
                    throw ValidationException::withMessages(['slug' => 'Choose a unique page slug outside reserved application routes (maximum 90 characters).']);
                }
                if ($data['page_group'] === 'system_template') {
                    throw ValidationException::withMessages(['page_group' => 'Application templates cannot be created through the CMS.']);
                }
                $page->fill(['route_key' => 'page.'.$data['slug'], 'template_key' => 'static_page', 'page_group' => $data['page_group'], 'status' => PageStatus::Draft]);
                $page->save();
            }
            $copy = $this->workingCopy($page);
            $locale = $data['locale'];
            $live = $page->translations()->where('locale', $locale)->first();
            $slug = str_starts_with($page->route_key, 'page.') ? $data['slug'] : $page->route_key;
            if (str_starts_with($page->route_key, 'page.') && (empty($slug) || ReservedRoutes::isReserved($slug))) {
                throw ValidationException::withMessages(['slug' => 'Choose a valid page slug.']);
            }
            if ($live?->published_at && $live->slug !== $slug) {
                throw ValidationException::withMessages(['slug' => 'Published page URLs are locked.']);
            }
            if (PageTranslation::where('locale', $locale)->where('slug', $slug)->where('page_id', '!=', $page->id)->exists()) {
                throw ValidationException::withMessages(['slug' => 'This page slug is already in use.']);
            }
            $translation = Arr::only($data, self::TRANSLATION_FIELDS);
            $translation['slug'] = $slug;
            $translation['body_sanitized'] = InputSanitizer::sanitizeBasicRichText($data['body_sanitized'] ?? '');
            $translation['effective_at'] = CmsContent::utcDate($data['effective_at'] ?? null);
            $copy['translations'][$locale] = $translation;
            CmsContent::checkMedia($data['featured_media_id'] ?? null, false, true);
            $copy['sections'][$locale] = ['faq_items' => $page->route_key === 'faq' ? array_values($data['faq_items'] ?? []) : [], 'search_placeholder' => $data['search_placeholder'] ?? null, 'empty_message' => $data['empty_message'] ?? null, 'media_id' => isset($data['featured_media_id']) ? (int) $data['featured_media_id'] : null];
            $copy['status'] = 'draft';
            $this->revise($page, $copy, $actor, 'page.saved', $data['change_note']);

            return $page->refresh();
        }, 3);
    }

    public function action(Page $record, string $action, array $data, User $actor): ?Page
    {
        Gate::forUser($actor)->authorize('pages.manage');

        return DB::transaction(function () use ($record, $action, $data, $actor) {
            $page = Page::whereKey($record->id)->lockForUpdate()->firstOrFail();
            CmsContent::checkVersion($page, $data['revision_id']);
            $this->assertEditable($page);
            $copy = $this->workingCopy($page);
            if ($action === 'publish') {
                Gate::forUser($actor)->authorize('publish', $page);
                if (empty($copy['translations']) || $copy['status'] !== 'draft') {
                    throw ValidationException::withMessages(['page' => 'Save a draft before publishing.']);
                }
                foreach ($copy['translations'] as $locale => $translation) {
                    CmsContent::checkMedia($copy['sections'][$locale]['media_id'] ?? null);
                    if (! in_array($page->route_key, self::EDITABLE_SYSTEM, true) && ! CmsContent::hasText($translation['body_sanitized'] ?? '') && empty($copy['sections'][$locale]['faq_items'])) {
                        throw ValidationException::withMessages(['body_sanitized' => 'Public pages need approved content before publication.']);
                    }
                    if (in_array($page->page_group, ['legal', 'editorial'], true) && ($data['reviewed'] ?? '') !== 'yes') {
                        throw ValidationException::withMessages(['reviewed' => 'Confirm that the owner-approved legal or editorial copy was reviewed.']);
                    }
                    $page->translations()->updateOrCreate(['locale' => $locale], $translation + ['published_at' => now()]);
                    $section = $copy['sections'][$locale] ?? [];
                    $page->sections()->updateOrCreate(['section_key' => 'content', 'locale_scope' => $locale], ['locale' => $locale, 'settings_json' => ['items' => $section['faq_items'] ?? [], 'search_placeholder' => $section['search_placeholder'] ?? null, 'empty_message' => $section['empty_message'] ?? null, 'media_id' => $section['media_id'] ?? null], 'is_enabled' => true, 'sort_order' => 0]);
                }
                $copy['status'] = 'published';
                $page->status = PageStatus::Published;
            } elseif ($action === 'archive') {
                if ($page->is_system_mandatory) {
                    throw ValidationException::withMessages(['page' => 'Mandatory pages cannot be disabled.']);
                }
                $copy['status'] = 'archived';
                $page->status = PageStatus::Archived;
            } elseif ($action === 'delete') {
                Gate::forUser($actor)->authorize('delete', $page);
                if ($page->is_system_mandatory || $page->translations()->whereNotNull('published_at')->exists() || ! str_starts_with($page->route_key, 'page.')) {
                    throw ValidationException::withMessages(['page' => 'Published and registered page history is retained. Archive an optional page instead.']);
                }
                $this->audit->record('page.deleted', 'page', $page->id, [], $actor->id);
                $page->current_revision_id = null;
                $page->save();
                $page->translations()->delete();
                $page->revisions()->delete();
                $page->delete();

                return null;
            } else {
                throw ValidationException::withMessages(['action' => 'Unknown page action.']);
            }
            $page->save();
            $this->revise($page, $copy, $actor, 'page.'.$action, $data['notes'] ?? '');
            DB::afterCommit(fn () => $this->config->invalidateAllPublicConfigCaches());

            return $page->refresh();
        }, 3);
    }

    public function assertEditable(Page $page): void
    {
        if ($page->page_group === 'system_template' && ! in_array($page->route_key, self::EDITABLE_SYSTEM, true)) {
            throw ValidationException::withMessages(['page' => 'Manage this generated surface through its article or category editor. RSS belongs to Phase 15.']);
        }
    }

    private function revise(Page $page, array $copy, User $actor, string $action, string $note): void
    {
        $revision = $page->revisions()->create(['revision_no' => (int) $page->revisions()->max('revision_no') + 1, 'editor_id' => $actor->id, 'config_snapshot_json' => $copy, 'change_note' => $note]);
        $page->current_revision_id = $revision->id;
        $page->save();
        $page->unsetRelation('currentRevision');
        $this->audit->record($action, 'page', $page->id, ['revision_id' => $revision->id, 'note' => $note], $actor->id);
    }
}
