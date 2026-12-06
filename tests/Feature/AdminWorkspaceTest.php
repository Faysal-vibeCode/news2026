<?php

namespace Tests\Feature;

use App\Models\Locale;
use App\Models\Media;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\MediaUsageService;
use Database\Seeders\FoundationReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(FoundationReferenceSeeder::class);
        $owner = User::factory()->create();
        $owner->roles()->attach(Role::where('key', 'owner')->sole());
        $this->actingAs($owner);
    }

    public function test_workspace_pages_and_social_urls_respect_existing_permissions_and_public_footer(): void
    {
        foreach (['statistics', 'reports', 'analyze-report', 'help', 'research/schedule', 'settings/language', 'social/page-urls'] as $path) {
            $this->get('/admin/'.$path)->assertOk();
        }
        $this->get('/admin/research/create?plan=tomorrow')->assertOk()->assertSee(now('Asia/Dhaka')->addDay()->toDateString());
        $this->get('/admin/search?q=Language')->assertOk()->assertSee('Search results')->assertSee(route('admin.settings.language'));
        $this->get('/admin/social/page-urls')->assertOk()->assertSee('Page URLs')->assertSee('Public profile URL');
        $this->post('/admin/social/page-urls', [
            'locale' => 'en', 'platform' => 'linkedin', 'external_url' => 'https://www.linkedin.com/company/workspace-test', 'label' => 'Workspace LinkedIn', 'is_enabled' => '1',
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.social.urls'));
        $this->get('/')->assertOk()->assertSee('https://www.linkedin.com/company/workspace-test');

        $user = User::factory()->create();
        $role = Role::where('key', 'editor')->sole();
        $role->permissions()->attach(Permission::where('key', 'articles.manage')->sole());
        $user->roles()->attach($role);
        $this->actingAs($user)->get('/admin/search?q=Language')->assertOk()->assertSee('No matching dashboard sections.');
        $this->get('/admin/social/page-urls')->assertForbidden();
        $this->put('/admin/settings/language', ['locale' => 'bn'])->assertForbidden();
    }

    public function test_global_language_and_pasted_font_awesome_icon_have_validated_effects(): void
    {
        $this->put('/admin/settings/language', ['locale' => 'bn'])->assertSessionHasNoErrors();
        $this->assertSame('bn', Locale::query()->where('is_default', true)->sole()->code);
        $this->get('/')->assertOk()->assertSee('lang="bn"', false);
        $this->putJson('/admin/settings/language', ['locale' => 'unknown'])->assertUnprocessable()->assertJsonValidationErrors('locale');

        $this->put('/admin/settings/logo/icon', ['icon' => '<i class="fa-solid fa-newspaper"></i>'])->assertSessionHasNoErrors();
        $this->get('/admin')->assertOk()->assertSee('class="fa-solid fa-newspaper" aria-hidden="true"', false);
        $this->putJson('/admin/settings/logo/icon', ['icon' => '<i class="fa-solid fa-newspaper" onclick="alert(1)"></i>'])
            ->assertUnprocessable()->assertJsonValidationErrors('icon');
        $this->put('/admin/settings/logo/icon', ['icon' => ''])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('settings', ['key' => 'admin.workspace_icon', 'value' => '']);
    }

    public function test_seo_modes_render_on_the_intended_page_and_reject_untrusted_code(): void
    {
        $endpoint = '/admin/settings/seo/profile';
        $site = '/?locale=en';
        $this->get('/admin/settings/seo')->assertOk()->assertSeeInOrder(['SEO/meta', 'AEO', 'GEO', 'SXO']);
        Storage::fake('public');
        Storage::disk('public')->put('tests/workspace-banner.webp', 'fixture');
        $image = Media::factory()->create([
            'disk' => 'public', 'storage_key' => 'tests/workspace-banner.webp', 'mime_type' => 'image/webp',
            'visibility' => 'public', 'rights_status' => 'cleared', 'alt_text' => 'Workspace banner',
        ]);
        foreach (['meta' => 'Metadata for readers.', 'aeo' => 'Answer in plain language.', 'geo' => 'Summary for assisted discovery.', 'sxo' => 'Preview for sharing.'] as $mode => $text) {
            $this->put($endpoint, ['mode' => $mode, 'url' => $site, 'description' => $text, 'og_image_media_id' => $image->id] +
                ($mode === 'geo' ? ['code' => '<script type="application/ld+json">{"@context":"https://schema.org","@type":"WebPage","name":"Harbor desk"}</script>'] : []))
                ->assertRedirect()->assertSessionHasNoErrors();
        }
        $this->assertNotEmpty(app(MediaUsageService::class)->references($image));

        $this->get($site)->assertOk()->assertSee('content="Metadata for readers."', false)
            ->assertSee('content="Preview for sharing."', false)->assertSee('tests/workspace-banner.webp', false)
            ->assertSee('"name":"Harbor desk"', false)->assertSee('"abstract":"Answer in plain language."', false)
            ->assertSee('"description":"Summary for assisted discovery."', false);
        $this->get('/?locale=bn')->assertOk()->assertDontSee('Metadata for readers.');
        $this->get('/latest-news')->assertOk()->assertDontSee('Metadata for readers.');
        foreach (['https://example.test/other', '//example.test/', '/admin', '/?q=other'] as $url) {
            $this->putJson($endpoint, ['mode' => 'aeo', 'url' => $url, 'description' => 'Example'])
                ->assertUnprocessable()->assertJsonValidationErrors('url');
        }
        $this->putJson($endpoint, ['mode' => 'aeo', 'url' => '/', 'description' => 'Example', 'code' => '<script>alert(1)</script>'])
            ->assertUnprocessable()->assertJsonValidationErrors('code');
    }
}
