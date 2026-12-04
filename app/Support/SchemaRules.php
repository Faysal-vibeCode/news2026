<?php

namespace App\Support;

use App\Enums\AdPlacementType;
use App\Enums\ArticleContentType;
use App\Enums\ArticleStatus;
use App\Enums\MediaRightsStatus;
use App\Enums\MediaVisibility;
use App\Enums\PageStatus;
use App\Enums\SocialDeliveryStatus;
use App\Enums\VerificationStatus;
use Illuminate\Validation\Rule;

/**
 * Foundational server-side validation rules aligned with Phase 02 MySQL constraints.
 */
final class SchemaRules
{
    /**
     * @return array<string, mixed>
     */
    public static function localeRules(): array
    {
        return [
            'code' => ['required', 'string', 'max:16', 'regex:/^[a-z]{2,3}(?:-[A-Za-z0-9]{2,8})*$/'],
            'name' => ['required', 'string', 'max:100'],
            'native_name' => ['required', 'string', 'max:100'],
            'script' => ['nullable', 'string', 'max:32'],
            'direction' => ['required', 'string', Rule::in(['ltr', 'rtl'])],
            'is_default' => ['boolean'],
            'is_active' => ['boolean'],
            'sort_order' => ['integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function categoryRules(): array
    {
        return [
            'slug' => ['required', 'string', 'max:190', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'default_name' => ['required', 'string', 'max:120'],
            'sort_order' => ['integer', 'min:0'],
            'is_active' => ['boolean'],
            'display_settings' => ['nullable', 'array'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function categoryTranslationRules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'locale' => ['required', 'string', 'max:16', 'exists:locales,code'],
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:190'],
            'description' => ['nullable', 'string'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function articleRules(): array
    {
        return [
            'author_id' => ['required', 'integer', 'exists:users,id'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'featured_media_id' => ['nullable', 'integer', 'exists:media,id'],
            'content_type' => ['required', Rule::enum(ArticleContentType::class)],
            'status' => ['required', Rule::enum(ArticleStatus::class)],
            'verification_status' => ['required', Rule::enum(VerificationStatus::class)],
            'is_featured' => ['boolean'],
            'is_story' => ['boolean'],
            'story_expires_at' => ['nullable', 'date'],
            'is_ai_assisted' => ['boolean'],
            'ai_disclosure_label' => ['nullable', 'string', 'max:120'],
            'event_date' => ['nullable', 'date'],
            'event_occurred_at' => ['nullable', 'date'],
            'scheduled_at' => ['nullable', 'date'],
            'published_at' => ['nullable', 'date'],
            'last_significant_corrected_at' => ['nullable', 'date'],
            'correction_reason' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function articleTranslationRules(): array
    {
        return [
            'article_id' => ['required', 'integer', 'exists:articles,id'],
            'locale' => ['required', 'string', 'max:16', 'exists:locales,code'],
            'slug' => ['required', 'string', 'max:190'],
            'headline' => ['required', 'string', 'max:255'],
            'summary' => ['nullable', 'string'],
            'body' => ['required', 'string'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string'],
            'canonical_url' => ['nullable', 'url:http,https', 'max:500'],
            'og_title' => ['nullable', 'string', 'max:255'],
            'og_description' => ['nullable', 'string'],
            'og_image_media_id' => ['nullable', 'integer', 'exists:media,id'],
            'robots_index' => ['boolean'],
            'verification_status' => ['required', Rule::enum(VerificationStatus::class)],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function articleSourceRules(): array
    {
        return [
            'article_id' => ['required', 'integer', 'exists:articles,id'],
            'revision_id' => ['nullable', 'integer', 'exists:article_revisions,id'],
            'url' => ['required', 'url:https', 'max:1000'],
            'normalized_url_hash' => ['required', 'string', 'size:64'],
            'publisher_name' => ['required', 'string', 'max:190'],
            'source_type' => ['required', 'string', Rule::in(['primary', 'official', 'secondary'])],
            'source_published_at' => ['nullable', 'date'],
            'retrieved_at' => ['required', 'date'],
            'evidence_excerpt' => ['nullable', 'string'],
            'content_fingerprint' => ['nullable', 'string', 'size:64'],
            'verification_status' => ['required', Rule::enum(VerificationStatus::class)],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function mediaRules(): array
    {
        return [
            'disk' => ['required', 'string', 'max:32', Rule::in(['local', 'public', 's3', 'r2', 'r2_public'])],
            'storage_key' => ['required', 'string', 'max:190'],
            'mime_type' => ['required', 'string', 'max:127'],
            'byte_size' => ['required', 'integer', 'min:1'],
            'width' => ['nullable', 'integer', 'min:1'],
            'height' => ['nullable', 'integer', 'min:1'],
            'visibility' => ['required', Rule::enum(MediaVisibility::class)],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'rights_status' => ['required', Rule::enum(MediaRightsStatus::class)],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function pageRules(): array
    {
        return [
            'route_key' => ['required', 'string', 'max:100'],
            'template_key' => ['required', 'string', 'max:64'],
            'page_group' => ['required', 'string', Rule::in(['public', 'legal', 'editorial', 'system_template'])],
            'status' => ['required', Rule::enum(PageStatus::class)],
            'is_system_mandatory' => ['boolean'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function pageTranslationRules(): array
    {
        return [
            'page_id' => ['required', 'integer', 'exists:pages,id'],
            'locale' => ['required', 'string', 'max:16', 'exists:locales,code'],
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:190'],
            'body_sanitized' => ['nullable', 'string'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string'],
            'canonical_url' => ['nullable', 'url:http,https', 'max:500'],
            'robots_directive' => ['required', 'string', 'max:64'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function settingRules(): array
    {
        return [
            'key' => ['required', 'string', 'max:120'],
            'group' => ['required', 'string', 'max:48'],
            'locale' => ['nullable', 'string', 'max:16', 'exists:locales,code'],
            'scope_key' => ['required', 'string', 'max:16'],
            'value_type' => ['required', 'string', Rule::in(['string', 'text', 'integer', 'boolean', 'json', 'media_id'])],
            'is_public' => ['boolean'],
            'is_sensitive' => ['boolean'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function redirectRules(): array
    {
        return [
            'locale' => ['required', 'string', 'max:16', 'exists:locales,code'],
            'old_path' => ['required', 'string', 'max:190', 'starts_with:/'],
            'destination_path' => ['required', 'string', 'max:500', 'different:old_path'],
            'status_code' => ['required', 'integer', Rule::in([301, 302, 307, 308])],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function socialDeliveryRules(): array
    {
        return [
            'publication_event_id' => ['required', 'integer', 'exists:publication_events,id'],
            'social_account_id' => ['required', 'integer', 'exists:social_accounts,id'],
            'status' => ['required', Rule::enum(SocialDeliveryStatus::class)],
            'payload_hash' => ['required', 'string', 'size:64'],
            'attempt_count' => ['integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function adConfigurationRules(): array
    {
        return [
            'ad_placement_id' => ['required', 'integer', 'exists:ad_placements,id'],
            'placement_type' => ['sometimes', Rule::enum(AdPlacementType::class)],
            'provider_key' => ['required', 'string', 'max:64'],
            'slot_identifier' => ['nullable', 'string', 'max:190', 'regex:/^[A-Za-z0-9_.:-]*$/'],
            'safe_config_json' => ['nullable', 'array'],
            'device_visibility' => ['required', 'string', Rule::in(['all', 'desktop', 'mobile'])],
            'frequency_cap_minutes' => ['nullable', 'integer', 'min:1', 'max:10080'],
            'is_active' => ['boolean'],
        ];
    }
}
