<?php

namespace Tests\Feature;

use App\Enums\PageStatus;
use App\Models\Media;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\SiteConfigurationService;
use App\Support\PublicSocialProfile;
use Database\Seeders\FoundationReferenceSeeder;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FooterCompletenessTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_and_settings_groups_link_the_requested_pages(): void
    {
        $owner = $this->owner();
        $response = $this->actingAs($owner)->get('/admin')->assertOk();
        $html = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR);
        $groups = [];
        foreach ($html->querySelectorAll('details.workspace-nav-details') as $group) {
            $title = trim($group->querySelector('summary')->textContent);
            $groups[$title] = [];
            foreach ($group->querySelectorAll('a') as $link) {
                $groups[$title][] = trim($link->textContent);
            }
        }
        $this->assertSame(['Access & Permissions', 'Password Security'], $groups['User & Access']);
        $this->assertSame(['Company Name', 'Footer', 'Logo', 'Legal Pages', 'Global Language'], $groups['Settings']);
        $legal = $this->get('/admin/settings/legal')->assertOk()->assertSeeInOrder(['About', 'Terms and Conditions', 'Privacy Policy', 'Contact Us']);
        foreach (Page::whereIn('route_key', ['about', 'terms', 'privacy-policy', 'contact'])->get() as $page) {
            $legal->assertSee(route('admin.pages.edit', $page));
            $this->get(route('admin.pages.edit', $page))->assertOk();
        }
        $editor = User::factory()->create();
        $role = Role::where('key', 'editor')->sole();
        $role->permissions()->attach(Permission::where('key', 'articles.manage')->sole());
        $editor->roles()->attach($role);
        $this->flushSession();
        $this->actingAs($editor)->get('/admin/settings/legal')->assertForbidden();
        $this->get('/admin/settings/company')->assertForbidden();
        $this->get('/admin/settings/logo')->assertForbidden();
        $this->get('/admin/settings/footer')->assertForbidden();
    }

    public function test_company_and_logo_forms_save_independently_and_update_the_public_header(): void
    {
        $this->actingAs($this->owner());
        Storage::fake('public');
        Storage::disk('public')->put('tests/company-logo.webp', 'fixture');
        $logo = Media::factory()->create([
            'disk' => 'public', 'storage_key' => 'tests/company-logo.webp', 'mime_type' => 'image/webp',
            'visibility' => 'public', 'rights_status' => 'cleared', 'alt_text' => 'Company logo',
        ]);

        $this->get('/admin/settings/company')->assertOk()->assertSee('name="brand_name"', false)->assertDontSee('name="logo_media_id"', false);
        $this->get('/admin/settings/logo')->assertOk()->assertSee('name="logo_media_id"', false)->assertDontSee('name="brand_name"', false);
        $this->put('/admin/settings/company', ['brand_name' => 'Harbor Company'])->assertSessionHasNoErrors();
        $this->put('/admin/settings/logo', ['logo_media_id' => $logo->id, 'brand_name' => 'Ignored name'])->assertSessionHasNoErrors();
        $this->put('/admin/settings/company', ['brand_name' => 'Harbor News Company', 'logo_media_id' => null])->assertSessionHasNoErrors();
        $this->put('/admin/settings/logo', ['logo_media_id' => 'invalid'])->assertSessionHasErrors('logo_media_id');
        $this->put('/admin/settings/company', ['brand_name' => ['invalid']])->assertSessionHasErrors('brand_name');
        $this->get('/')->assertOk()->assertSee('Harbor News Company')->assertSee('tests/company-logo.webp', false);
    }

    public function test_footer_settings_render_an_icon_link_for_each_supported_platform(): void
    {
        $this->actingAs($this->owner())->get('/admin/settings/footer')->assertOk()
            ->assertSee('Social Media Links')->assertSee('Platform and icon')->assertSee('Add Profile');
        $urls = [
            'facebook' => 'https://facebook.com/harbor-test',
            'instagram' => 'https://instagram.com/harbor-test',
            'x' => 'https://x.com/harbor-test',
            'pinterest' => 'https://pinterest.com/harbor-test',
            'telegram' => 'https://t.me/harbor_test',
            'threads' => 'https://threads.com/@harbor-test',
            'tiktok' => 'https://tiktok.com/@harbor-test',
            'youtube' => 'https://youtube.com/@harbor-test',
            'linkedin' => 'https://linkedin.com/company/harbor-test',
            'github' => 'https://github.com/harbor-test',
            'bluesky' => 'https://bsky.app/profile/harbor-test.example',
            'reddit' => 'https://reddit.com/r/harbor-test',
            'discord' => 'https://discord.com/channels/12345/67890',
            'whatsapp' => 'https://whatsapp.com/channel/12345ABC',
        ];
        $this->assertSame(array_keys(PublicSocialProfile::PLATFORMS), array_keys($urls));
        $endpoint = route('admin.settings.footer.follow-us.store');
        $payload = ['locale' => 'en', 'is_enabled' => 1, 'open_in_new_tab' => 1];
        foreach ($urls as $key => $url) {
            $this->post($endpoint, $payload + ['platform' => $key, 'label' => ucfirst($key).' profile', 'external_url' => $url])
                ->assertSessionHasNoErrors();
        }
        $this->post($endpoint, $payload + ['platform' => 'youtube', 'label' => 'Invalid destination', 'external_url' => $urls['facebook']])
            ->assertSessionHasErrors('platform');
        $response = $this->get('/')->assertOk()->assertDontSee('Invalid destination');
        $html = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR);
        $this->assertCount(14, $html->querySelectorAll('nav.footer-social-profiles a'));
        foreach ($urls as $key => $url) {
            $link = $html->querySelector('nav.footer-social-profiles a[aria-label="'.ucfirst($key).' profile"]');
            $this->assertNotNull($link);
            $this->assertSame($url, $link->getAttribute('href'));
            $this->assertSame('_blank', $link->getAttribute('target'));
            $this->assertNotNull($link->querySelector('svg path'));
        }
        $this->get('/?locale=bn')->assertOk()->assertDontSee($urls['whatsapp']);
    }

    public function test_reference_links_are_localized_and_existing_disabled_items_are_preserved(): void
    {
        $owner = $this->owner();
        $link = NavigationItem::create([
            'locale' => 'en', 'menu_group' => 'footer', 'label' => 'Desk information',
            'route_key' => 'about', 'is_enabled' => false, 'sort_order' => 77,
        ]);
        $endpoint = route('admin.settings.footer.reference-links');
        $this->post($endpoint)->assertRedirect(route('admin.login'));
        $this->actingAs($owner)->post($endpoint)->assertSessionHas('status', 'Added 17 reference footer links.');
        $this->post($endpoint)->assertSessionHas('status', 'Reference footer links are already configured.');
        $this->assertDatabaseCount('navigation_items', 18);
        $this->assertDatabaseHas('navigation_items', ['id' => $link->id, 'is_enabled' => false, 'sort_order' => 77]);

        $this->get('/')->assertOk()->assertSee('RSS Feed')->assertDontSee('Desk information')->assertDontSee('>Contact<', false);
        $this->get('/?locale=bn')->assertOk()->assertSee('আরএসএস ফিড')->assertSee('/rss.xml?locale=bn', false);
        $this->get('/rss.xml?locale=bn')->assertOk()->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8');
        $this->assertDatabaseHas('audit_logs', ['action' => 'footer.reference_links_added', 'actor_id' => $owner->id]);
    }

    public function test_footer_custom_page_tracks_localized_slug_visibility_and_description(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner)->put(route('admin.settings.footer.update'), [
            'footer_description' => '<b>Unsafe</b>',
        ])->assertSessionHasErrors('footer_description');
        $this->put(route('admin.settings.footer.update'), ['footer_description' => 'Independent newsroom information.'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('settings', ['key' => 'site.footer_description', 'value' => 'Independent newsroom information.']);

        $page = Page::create(['route_key' => 'page.fixture-policy', 'status' => PageStatus::Draft, 'template_key' => 'static_page', 'page_group' => 'legal']);
        PageTranslation::factory()->for($page)->create(['locale' => 'bn', 'title' => 'পরীক্ষামূলক নীতি', 'slug' => 'পরীক্ষামূলক-নীতি']);
        $payload = ['route_key' => $page->route_key, 'destination_type' => 'route', 'label' => 'নীতির বিবরণ', 'locale' => 'bn', 'menu_group' => 'legal', 'is_enabled' => '1'];
        $this->post(route('admin.settings.navigation.store'), $payload)->assertSessionHasErrors('route_key');
        $page->update(['status' => PageStatus::Published]);
        $this->post(route('admin.settings.navigation.store'), $payload)->assertSessionHasNoErrors();
        $link = NavigationItem::where('route_key', $page->route_key)->sole();
        $href = '/pages/'.rawurlencode('পরীক্ষামূলক-নীতি').'?locale=bn';
        $this->get('/?locale=bn')->assertOk()->assertSee('Independent newsroom information.')->assertSee($href, false)->assertSee('নীতির বিবরণ');
        $this->get($href)->assertOk()->assertSee('পরীক্ষামূলক নীতি');
        $this->get('/?locale=en')->assertOk()->assertDontSee('নীতির বিবরণ');

        $page->update(['status' => PageStatus::Archived]);
        app(SiteConfigurationService::class)->invalidateAllPublicConfigCaches();
        $this->get('/?locale=bn')->assertOk()->assertDontSee('নীতির বিবরণ');
        $this->get($href)->assertNotFound();
        $this->put(route('admin.settings.navigation.update', $link), array_replace($payload, ['is_enabled' => '0']))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('navigation_items', ['id' => $link->id, 'is_enabled' => false]);
    }

    public function test_account_directory_requires_owner_and_omits_email(): void
    {
        $owner = $this->owner();
        $operator = User::factory()->create(['name' => 'Isolated settings operator', 'email' => 'isolated-operator@example.invalid']);
        $role = Role::where('key', 'editor')->sole();
        $role->permissions()->attach(Permission::where('key', 'settings.manage')->sole());
        $operator->roles()->attach($role);
        $endpoint = '/admin/security/permissions';
        $this->actingAs($owner)->get($endpoint)->assertOk()->assertSee('Isolated settings operator')->assertDontSee($operator->email)->assertSee('বাংলা');
        $this->actingAs($operator)->get($endpoint)->assertOk()->assertDontSee('>Accounts<', false)->assertSee('বাংলা');
    }

    public function test_policy_presets_create_only_owner_editable_drafts(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner)->get('/admin/pages/create?policy=cookie-policy&locale=bn')
            ->assertOk()->assertSee('কুকি নীতি')->assertSee('noindex,nofollow');
        $this->assertDatabaseMissing('pages', ['route_key' => 'page.cookie-policy']);
        $this->post('/admin/pages', [
            'revision_id' => 0, 'locale' => 'bn', 'title' => 'কুকি নীতি', 'slug' => 'cookie-policy',
            'page_group' => 'legal', 'robots_directive' => 'noindex,nofollow', 'change_note' => 'Prepare for owner review',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('pages', ['route_key' => 'page.cookie-policy', 'status' => 'draft']);
        $this->get('/pages/cookie-policy?locale=bn')->assertNotFound();
        $this->get('/admin/pages')->assertOk()->assertDontSee('Draft: Cookie Policy')->assertSee('View generated RSS feed');
    }

    private function owner(): User
    {
        $this->seed(FoundationReferenceSeeder::class);
        $owner = User::factory()->create();
        $owner->roles()->attach(Role::where('key', 'owner')->sole());

        return $owner;
    }
}
