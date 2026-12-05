<?php

namespace Database\Seeders;

use App\Enums\AdPlacementType;
use App\Enums\PageStatus;
use App\Models\AdPlacement;
use App\Models\Locale;
use App\Models\Page;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Deterministic, idempotent structural reference seeder (no demo articles, credentials, or legal copy).
 */
class FoundationReferenceSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['key' => 'owner', 'name' => 'Owner', 'description' => 'Full platform governance', 'is_system' => true],
            ['key' => 'admin', 'name' => 'Administrator', 'description' => 'Site and editorial management', 'is_system' => true],
            ['key' => 'editor', 'name' => 'Editor', 'description' => 'Editorial drafting and review', 'is_system' => true],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['key' => $role['key']], $role);
        }

        $permissions = [
            ['key' => 'articles.manage', 'group' => 'editorial', 'description' => 'Create and edit article drafts'],
            ['key' => 'articles.publish', 'group' => 'editorial', 'description' => 'Publish or correct verified articles'],
            ['key' => 'pages.manage', 'group' => 'cms', 'description' => 'Edit and publish public/legal pages'],
            ['key' => 'media.manage', 'group' => 'media', 'description' => 'Upload and manage media records'],
            ['key' => 'ai.manage', 'group' => 'ai', 'description' => 'Configure AI providers and runs'],
            ['key' => 'social.manage', 'group' => 'social', 'description' => 'Configure social channels and retries'],
            ['key' => 'ads.manage', 'group' => 'ads', 'description' => 'Configure ad placements'],
            ['key' => 'settings.manage', 'group' => 'system', 'description' => 'Manage site settings and redirects'],
        ];

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(['key' => $permission['key']], $permission);
        }

        $ownerRole = Role::where('key', 'owner')->first();
        if ($ownerRole) {
            $ownerRole->permissions()->syncWithoutDetaching(Permission::pluck('id')->all());
        }

        $locales = [
            ['code' => 'en', 'name' => 'English', 'native_name' => 'English', 'script' => 'Latn', 'direction' => 'ltr', 'is_default' => true, 'is_active' => true, 'sort_order' => 1],
            ['code' => 'bn', 'name' => 'Bengali', 'native_name' => 'বাংলা', 'script' => 'Beng', 'direction' => 'ltr', 'is_default' => false, 'is_active' => true, 'sort_order' => 2],
        ];

        foreach ($locales as $locale) {
            Locale::updateOrCreate(['code' => $locale['code']], $locale);
        }

        $placements = [
            ['placement_key' => 'header_banner', 'placement_type' => AdPlacementType::Banner, 'description' => 'Header banner slot', 'is_active' => false],
            ['placement_key' => 'in_content_banner', 'placement_type' => AdPlacementType::Banner, 'description' => 'In-article banner slot', 'is_active' => false],
            ['placement_key' => 'sidebar_banner', 'placement_type' => AdPlacementType::Banner, 'description' => 'Sidebar banner slot', 'is_active' => false],
            ['placement_key' => 'footer_banner', 'placement_type' => AdPlacementType::Banner, 'description' => 'Footer banner slot', 'is_active' => false],
            ['placement_key' => 'interstitial', 'placement_type' => AdPlacementType::Interstitial, 'description' => 'Policy-compliant dismissible interstitial', 'is_active' => false],
        ];

        foreach ($placements as $placement) {
            AdPlacement::firstOrCreate(['placement_key' => $placement['placement_key']], $placement);
        }

        $pages = [
            ['route_key' => 'home', 'template_key' => 'home', 'page_group' => 'system_template', 'is_system_mandatory' => true],
            ['route_key' => 'category', 'template_key' => 'category_listing', 'page_group' => 'system_template', 'is_system_mandatory' => true],
            ['route_key' => 'news.detail', 'template_key' => 'article_detail', 'page_group' => 'system_template', 'is_system_mandatory' => true],
            ['route_key' => 'stories', 'template_key' => 'stories_listing', 'page_group' => 'system_template', 'is_system_mandatory' => false],
            ['route_key' => 'latest-news', 'template_key' => 'latest_listing', 'page_group' => 'system_template', 'is_system_mandatory' => true],
            ['route_key' => 'all-news', 'template_key' => 'all_listing', 'page_group' => 'system_template', 'is_system_mandatory' => true],
            ['route_key' => 'search', 'template_key' => 'search', 'page_group' => 'system_template', 'is_system_mandatory' => true],
            ['route_key' => 'blog.index', 'template_key' => 'blog_listing', 'page_group' => 'system_template', 'is_system_mandatory' => false],
            ['route_key' => 'blog.detail', 'template_key' => 'blog_detail', 'page_group' => 'system_template', 'is_system_mandatory' => false],
            ['route_key' => 'faq', 'template_key' => 'faq', 'page_group' => 'public', 'is_system_mandatory' => false],
            ['route_key' => 'about', 'template_key' => 'static_page', 'page_group' => 'editorial', 'is_system_mandatory' => true],
            ['route_key' => 'contact', 'template_key' => 'contact', 'page_group' => 'public', 'is_system_mandatory' => true],
            ['route_key' => 'editorial-policy', 'template_key' => 'legal_page', 'page_group' => 'editorial', 'is_system_mandatory' => true],
            ['route_key' => 'corrections', 'template_key' => 'legal_page', 'page_group' => 'editorial', 'is_system_mandatory' => true],
            ['route_key' => 'privacy-policy', 'template_key' => 'legal_page', 'page_group' => 'legal', 'is_system_mandatory' => true],
            ['route_key' => 'terms', 'template_key' => 'legal_page', 'page_group' => 'legal', 'is_system_mandatory' => true],
            ['route_key' => 'rss', 'template_key' => 'rss_feed', 'page_group' => 'system_template', 'is_system_mandatory' => false],
        ];

        foreach ($pages as $page) {
            $reference = Page::firstOrNew(
                ['route_key' => $page['route_key']],
                ['status' => PageStatus::Draft],
            );
            $reference->fill($page)->save();
        }
    }
}
