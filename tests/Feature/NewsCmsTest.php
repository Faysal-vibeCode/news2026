<?php

namespace Tests\Feature;

use App\Enums\ArticleStatus;
use App\Enums\PageStatus;
use App\Models\Article;
use App\Models\ArticleTranslation;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Media;
use App\Models\Page;
use App\Models\Permission;
use App\Models\PublicationEvent;
use App\Models\Role;
use App\Models\User;
use App\Services\ArticleCmsService;
use App\Services\CategoryCmsService;
use App\Services\PageCmsService;
use App\Support\InputSanitizer;
use Database\Seeders\FoundationReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NewsCmsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Category $category;

    private Media $image;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('news_app_test', DB::connection()->getDatabaseName());
        $this->seed(FoundationReferenceSeeder::class);
        $this->owner = User::factory()->create(['name' => 'Synthetic CMS Reviewer']);
        $this->owner->roles()->attach(Role::where('key', 'owner')->first());
        $this->category = Category::factory()->create(['default_name' => 'Synthetic CMS Desk', 'slug' => 'synthetic-cms-desk', 'is_active' => true]);
        Storage::fake('public');
        Storage::disk('public')->put('cms-test.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lZsAAAAASUVORK5CYII='));
        $this->image = Media::factory()->create(['disk' => 'public', 'storage_key' => 'cms-test.png', 'visibility' => 'public', 'rights_status' => 'cleared', 'alt_text' => 'Synthetic CMS test pixel', 'mime_type' => 'image/png', 'uploaded_by' => $this->owner->id]);
        $this->actingAs($this->owner);
    }

    private function payload(array $overrides = []): array
    {
        return array_replace([
            'revision_id' => 0, 'locale' => 'en', 'headline' => '[SYNTHETIC CMS] Editorial fixture', 'slug' => 'synthetic-cms-editorial-fixture', 'summary' => 'Synthetic test content, not reporting.',
            'body' => '<p>This is an explicitly synthetic editorial workflow test.</p>', 'author_id' => $this->owner->id, 'category_id' => $this->category->id, 'content_type' => 'news',
            'featured_media_id' => $this->image->id, 'is_featured' => 1, 'is_story' => 1, 'robots_index' => 1,
            'sources' => [['url' => 'https://evidence.example.test/synthetic', 'publisher_name' => 'Synthetic evidence fixture', 'source_type' => 'primary', 'retrieved_at' => now()->subMinute()->toDateTimeString(), 'evidence_excerpt' => 'Synthetic evidence for a test only.', 'verification_notes' => 'Synthetic corroboration fixture; no real event is asserted.']],
        ], $overrides);
    }

    private function draft(array $overrides = []): Article
    {
        return app(ArticleCmsService::class)->save(null, $this->payload($overrides), $this->owner);
    }

    private function act(Article $article, string $action, array $overrides = []): ?Article
    {
        return app(ArticleCmsService::class)->action($article->refresh(), $action, array_replace(['revision_id' => $article->current_revision_id, 'confirm' => 'yes', 'notes' => 'Synthetic test review; no authentic news claim.'], $overrides), $this->owner);
    }

    private function publish(Article $article): Article
    {
        foreach (['submit', 'verify', 'approve', 'publish'] as $action) {
            $article = $this->act($article, $action);
        }

        return $article;
    }

    private function pagePayload(array $overrides = []): array
    {
        return array_replace(['revision_id' => 0, 'locale' => 'en', 'title' => '[SYNTHETIC CMS] Page fixture', 'slug' => 'synthetic-cms-page', 'body_sanitized' => '<p>Synthetic policy fixture, not legal advice or real publisher practices.</p>', 'page_group' => 'public', 'robots_directive' => 'index,follow', 'change_note' => 'Synthetic test revision.'], $overrides);
    }

    public function test_all_cms_forms_and_lists_render_without_placeholder_actions(): void
    {
        $article = $this->draft();
        $page = app(PageCmsService::class)->save(null, $this->pagePayload(), $this->owner);
        foreach (['/admin/news-posts', '/admin/news-posts/create', '/admin/news-posts/'.$article->id.'/edit', '/admin/categories', '/admin/categories/create', '/admin/categories/'.$this->category->id.'/edit', '/admin/pages', '/admin/pages/create', '/admin/pages/'.$page->id.'/edit'] as $url) {
            $response = $this->get($url)->assertOk()->assertDontSee('href="#"', false);
            $this->assertSame(1, substr_count($response->getContent(), '<h1'));
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        }
    }

    public function test_draft_save_allows_incomplete_body_but_never_exposes_it_publicly(): void
    {
        $this->post('/admin/news-posts', $this->payload(['body' => '', 'sources' => [], 'featured_media_id' => null]))->assertSessionHasNoErrors()->assertRedirect();
        $article = Article::firstOrFail();
        $this->assertSame(ArticleStatus::Draft, $article->status);
        $this->get('/news/synthetic-cms-editorial-fixture')->assertNotFound();
        foreach (['/', '/all-news', '/latest-news', '/stories', '/search?q=Editorial'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('[SYNTHETIC CMS] Editorial fixture');
        }
        $this->post('/admin/news-posts/'.$article->id.'/actions/submit', ['revision_id' => $article->current_revision_id, 'confirm' => 'yes'])->assertSessionHasErrors('body');
    }

    public function test_real_manual_workflow_persists_outbox_sources_metadata_and_public_sections(): void
    {
        $article = $this->draft(['seo_title' => 'Synthetic SEO title', 'seo_description' => 'Synthetic description', 'og_title' => 'Synthetic share title', 'og_description' => 'Synthetic share description', 'canonical_url' => config('app.url').'/news/synthetic-cms-editorial-fixture']);
        foreach (['submit', 'verify', 'approve', 'publish'] as $action) {
            $this->post('/admin/news-posts/'.$article->id.'/actions/'.$action, ['revision_id' => $article->refresh()->current_revision_id, 'confirm' => 'yes', 'notes' => 'Synthetic review fixture.'])->assertSessionHasNoErrors()->assertRedirect();
        }
        $article->refresh();
        $this->assertSame(ArticleStatus::Published, $article->status);
        $this->assertNotNull($article->published_at);
        $this->assertSame('verified', $article->sources->first()->verification_status->value);
        $this->assertSame(1, $article->publicationEvents()->count());
        $this->get('/news/synthetic-cms-editorial-fixture')->assertOk()->assertSee('Synthetic SEO title')->assertSee('Synthetic share title')->assertSee('https://evidence.example.test/synthetic', false)->assertDontSee('Synthetic review fixture.');
        foreach (['/', '/category/synthetic-cms-desk', '/latest-news', '/all-news', '/stories', '/search?q=Editorial'] as $url) {
            $this->get($url)->assertOk()->assertSee('[SYNTHETIC CMS] Editorial fixture');
        }
    }

    public function test_unapproved_publication_invalid_transitions_and_privileged_fields_are_rejected(): void
    {
        $article = $this->draft();
        $this->post('/admin/news-posts/'.$article->id.'/actions/publish', ['revision_id' => $article->current_revision_id, 'confirm' => 'yes'])->assertSessionHasErrors('status');
        $this->post('/admin/news-posts', $this->payload(['status' => 'published', 'verification_status' => 'verified', 'published_at' => now()->toAtomString()]))->assertSessionHasErrors(['status', 'verification_status', 'published_at']);
        $this->assertSame(1, Article::count());
        $this->assertSame(0, PublicationEvent::count());
        $this->assertSame(ArticleStatus::Draft, $article->refresh()->status);
    }

    public function test_permissions_guest_preview_and_live_revocation_are_enforced(): void
    {
        $article = $this->draft();
        $role = Role::create(['key' => 'cms-test-drafter', 'name' => 'Synthetic drafter']);
        $role->permissions()->attach(Permission::where('key', 'articles.manage')->first());
        $drafter = User::factory()->create();
        $drafter->roles()->attach($role);
        $this->flushSession();
        $this->actingAs($drafter)->get('/admin/news-posts')->assertOk();
        $this->get('/admin/categories')->assertOk();
        $this->get('/admin/pages')->assertForbidden();
        $this->post('/admin/news-posts/'.$article->id.'/actions/publish', ['revision_id' => $article->current_revision_id, 'confirm' => 'yes'])->assertForbidden();
        $this->get('/admin/news-posts/'.$article->id.'/preview')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $role->permissions()->detach();
        $this->get('/admin/news-posts')->assertRedirect('/admin/login');
        $this->get('/admin/news-posts/'.$article->id.'/preview')->assertRedirect('/admin/login');
    }

    public function test_verification_requires_evidence_notes_and_cleared_media(): void
    {
        $payload = $this->payload();
        $payload['sources'][0]['evidence_excerpt'] = '';
        $article = $this->draft($payload);
        $this->act($article, 'submit');
        $this->post('/admin/news-posts/'.$article->id.'/actions/verify', ['revision_id' => $article->refresh()->current_revision_id, 'confirm' => 'yes', 'notes' => 'Synthetic'])->assertSessionHasErrors('sources');
        $this->image->update(['rights_status' => 'pending']);
        $this->post('/admin/news-posts', $this->payload(['slug' => 'other']))->assertSessionHasErrors('featured_media_id');
        $this->assertSame(0, PublicationEvent::count());
    }

    public function test_html_allowlist_handles_encoded_unquoted_and_malformed_xss(): void
    {
        foreach (['<a href=javascript:alert(1) onclick=evil()>x</a>', '<a href="java&#x73;cript:alert(1)">x</a>', '<a href="java&#10;script:alert(1)">x</a>', '<p style=color:red id=x onmouseover=evil()>x</p>', '<svg><a onload=evil()>bad</a></svg><math><mtext>bad</mtext></math>', '<img src=x onerror=evil()><iframe srcdoc="bad"></iframe>', '<a href="//evil.test">x</a><a href="data:text/html,evil">x</a>'] as $payload) {
            $safe = InputSanitizer::sanitizeBasicRichText($payload);
            foreach (['javascript', 'onclick', 'onmouseover', '<svg', '<math', '<img', '<iframe', 'style=', 'data:', 'href="//'] as $bad) {
                $this->assertStringNotContainsString($bad, strtolower($safe));
            }
            $this->assertSame($safe, InputSanitizer::sanitizeBasicRichText($safe));
        }
        $safe = InputSanitizer::sanitizeBasicRichText('<h2>বাংলা</h2><p><strong>Safe</strong> <a href="https://example.test/path?a=1&amp;b=2">link</a></p>');
        $this->assertStringContainsString('<h2>বাংলা</h2>', $safe);
        $this->assertStringContainsString('href="https://example.test/path?a=1&amp;b=2"', $safe);
        $article = $this->draft(['body' => '<p onclick=evil()>Synthetic safe text</p><script>alert(1)</script>']);
        $this->assertSame('<p>Synthetic safe text</p>', $article->translations->first()->body);
        $this->get('/admin/news-posts/'.$article->id.'/preview')->assertOk()->assertSee('<p>Synthetic safe text</p>', false)->assertDontSee('onclick=evil', false)->assertDontSee('application/ld+json', false);
    }

    public function test_stale_revisions_duplicate_slugs_and_editing_approved_copy_are_safe(): void
    {
        $article = $this->draft();
        $original = $article->current_revision_id;
        $this->act($article, 'submit');
        $this->putJson('/admin/news-posts/'.$article->id, $this->payload(['revision_id' => $original]))->assertConflict();
        $this->act($article, 'verify');
        $this->act($article, 'approve');
        $this->put('/admin/news-posts/'.$article->id, $this->payload(['revision_id' => $article->refresh()->current_revision_id, 'headline' => 'Synthetic revised headline']))->assertSessionHasNoErrors();
        $this->assertSame('draft', app(ArticleCmsService::class)->workingCopy($article->refresh())['status']);
        $this->post('/admin/news-posts', $this->payload())->assertSessionHasErrors('slug');
        $this->assertSame(1, Article::count());
    }

    public function test_corrections_are_staged_until_reverification_preserve_url_and_emit_no_duplicate_share(): void
    {
        config(['seo.publisher_name' => 'Synthetic CMS Publisher']);
        $article = $this->draft();
        $this->get('/news-sitemap-1.xml')->assertOk()->assertDontSee('synthetic-cms-editorial-fixture', false);
        $article = $this->publish($article);
        $publishedAt = $article->published_at->toISOString();
        $newsDate = $article->published_at->toAtomString();
        $this->get('/news-sitemap-1.xml')->assertOk()->assertSee('synthetic-cms-editorial-fixture', false)
            ->assertSee('<news:publication_date>'.$newsDate.'</news:publication_date>', false);
        $payload = $this->payload(['revision_id' => $article->current_revision_id, 'headline' => '[SYNTHETIC CMS] Corrected fixture', 'correction_reason' => 'Synthetic significant correction test.']);
        $this->put('/admin/news-posts/'.$article->id, $payload)->assertSessionHasNoErrors();
        $this->get('/news/synthetic-cms-editorial-fixture')->assertSee('[SYNTHETIC CMS] Editorial fixture')->assertDontSee('[SYNTHETIC CMS] Corrected fixture');
        $this->get('/admin/news-posts/'.$article->id.'/preview')->assertSee('[SYNTHETIC CMS] Corrected fixture');
        $this->get('/news-sitemap-1.xml')->assertOk()->assertSee('[SYNTHETIC CMS] Editorial fixture')->assertDontSee('[SYNTHETIC CMS] Corrected fixture');
        foreach (['submit', 'verify', 'approve'] as $action) {
            $this->act($article, $action);
        }
        $board = route('admin.research.schedule');
        $this->get($board)->assertOk()->assertSee('[SYNTHETIC CMS] Corrected fixture');
        $this->post(route('admin.research.schedule.store', $article), [
            'revision_id' => $article->refresh()->current_revision_id, 'confirm' => 'yes',
            'scheduled_at' => now('UTC')->addHour()->toAtomString(),
        ])->assertSessionHasNoErrors()->assertRedirect($board);
        $this->get($board)->assertOk()->assertSee('[SYNTHETIC CMS] Corrected fixture');
        $this->get('/news/synthetic-cms-editorial-fixture')->assertSee('[SYNTHETIC CMS] Editorial fixture')->assertDontSee('[SYNTHETIC CMS] Corrected fixture');
        $this->act($article, 'cancel-schedule');
        $article = $this->act($article, 'publish');
        $this->assertSame($publishedAt, $article->published_at->toISOString());
        $this->assertNotNull($article->last_significant_corrected_at);
        $this->assertSame(1, $article->publicationEvents()->count());
        $this->get('/news/synthetic-cms-editorial-fixture')->assertSee('[SYNTHETIC CMS] Corrected fixture')->assertSee('Synthetic significant correction test.');
        $this->get('/news-sitemap-1.xml')->assertOk()->assertSee('[SYNTHETIC CMS] Corrected fixture')
            ->assertSee('<news:publication_date>'.$newsDate.'</news:publication_date>', false);
        $this->put('/admin/news-posts/'.$article->id, array_replace($payload, ['revision_id' => $article->current_revision_id, 'slug' => 'changed-url']))->assertSessionHasErrors('slug');
        $this->assertGreaterThan(8, $article->revisions()->count());
        $this->act($article, 'withdraw');
        $this->get('/news-sitemap-1.xml')->assertOk()->assertDontSee('synthetic-cms-editorial-fixture', false);
        $this->get('/news/synthetic-cms-editorial-fixture')->assertNotFound();
    }

    public function test_withdrawal_removes_public_content_and_retains_history(): void
    {
        $article = $this->publish($this->draft());
        $this->act($article, 'withdraw');
        $this->get('/news/synthetic-cms-editorial-fixture')->assertNotFound();
        foreach (['/', '/all-news', '/stories', '/search?q=Editorial'] as $url) {
            $this->get($url)->assertDontSee('[SYNTHETIC CMS] Editorial fixture');
        }
        $this->post('/admin/news-posts/'.$article->id.'/actions/delete', ['revision_id' => $article->refresh()->current_revision_id, 'confirm' => 'yes'])->assertForbidden();
        $this->assertSame(1, PublicationEvent::count());
        $this->assertGreaterThan(0, $article->revisions()->count());
    }

    public function test_schedule_prevents_early_exposure_and_cancellation_is_explicit(): void
    {
        $article = $this->draft();
        foreach (['submit', 'verify', 'approve'] as $action) {
            $this->act($article, $action);
        }
        $board = route('admin.research.schedule');
        $this->get($board)->assertOk()->assertSee('Schedule an approved post');
        $tomorrow = now('Asia/Dhaka')->addDay()->setTime(9, 0);
        $this->post(route('admin.research.schedule.store', $article), [
            'revision_id' => $article->refresh()->current_revision_id, 'confirm' => 'yes',
            'schedule_timezone' => 'Asia/Dhaka', 'scheduled_at' => $tomorrow->format('Y-m-d\TH:i'),
        ])->assertSessionHasNoErrors()->assertRedirect($board);
        $this->assertTrue($article->refresh()->scheduled_at->equalTo($tomorrow));
        $this->get($board)->assertOk()->assertSee('09:00');
        $this->get('/news/synthetic-cms-editorial-fixture')->assertNotFound();
        $this->post('/admin/news-posts/'.$article->id.'/actions/publish', ['revision_id' => $article->refresh()->current_revision_id, 'confirm' => 'yes'])->assertSessionHasErrors('scheduled_at');
        $this->travelTo($tomorrow->copy()->addMinute(), fn () => $this->get($board)->assertOk()->assertSee('Due'));
        $this->act($article, 'cancel-schedule');
        $this->assertNull($article->refresh()->scheduled_at);
        $this->act($article, 'publish');
        $this->get('/news/synthetic-cms-editorial-fixture')->assertOk();
    }

    public function test_publication_failure_rolls_back_article_revision_audit_and_outbox(): void
    {
        $article = $this->draft();
        foreach (['submit', 'verify', 'approve'] as $action) {
            $this->act($article, $action);
        }
        $oldRevision = $article->refresh()->current_revision_id;
        $auditCount = AuditLog::count();
        PublicationEvent::creating(function (): void {
            throw new \RuntimeException('Synthetic outbox persistence failure');
        });
        try {
            $this->act($article, 'publish');
            $this->fail('Expected transaction failure.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Synthetic outbox persistence failure', $e->getMessage());
        } finally {
            PublicationEvent::flushEventListeners();
        }
        $this->assertSame($oldRevision, $article->refresh()->current_revision_id);
        $this->assertSame(ArticleStatus::Approved, $article->status);
        $this->assertNull($article->published_at);
        $this->assertSame($auditCount, AuditLog::count());
        $this->assertSame(0, PublicationEvent::count());
        $this->get('/news/synthetic-cms-editorial-fixture')->assertNotFound();
    }

    public function test_categories_support_localization_seo_order_visibility_and_safe_deletion(): void
    {
        $data = ['locale' => 'en', 'name' => 'Synthetic Category', 'slug' => 'synthetic-category', 'sort_order' => 2, 'is_active' => 1, 'translation_active' => 1, 'description' => 'Synthetic category description', 'seo_title' => 'Synthetic category SEO'];
        $this->post('/admin/categories', $data)->assertSessionHasNoErrors();
        $category = Category::where('slug', 'synthetic-category')->firstOrFail();
        $this->get('/category/synthetic-category')->assertOk()->assertSee('Synthetic category description')->assertSee('Synthetic category SEO');
        $version = CategoryCmsService::version($category);
        $this->put('/admin/categories/'.$category->id, array_replace($data, ['version' => $version, 'locale' => 'bn', 'name' => 'পরীক্ষার বিভাগ', 'slug' => 'পরীক্ষা-বিভাগ']))->assertSessionHasNoErrors();
        $this->get('/category/'.rawurlencode('পরীক্ষা-বিভাগ').'?locale=bn')->assertOk()->assertSee('পরীক্ষার বিভাগ');
        $this->putJson('/admin/categories/'.$category->id, $data + ['version' => $version])->assertConflict();
        $this->delete('/admin/categories/'.$category->id, ['confirm' => 'yes', 'version' => CategoryCmsService::version($category->refresh())])->assertSessionHasNoErrors();
        $this->assertNull($category->fresh());
        $this->draft();
        $this->delete('/admin/categories/'.$this->category->id, ['confirm' => 'yes', 'version' => CategoryCmsService::version($this->category)])->assertSessionHasErrors('category');
        $this->assertSame(1, Article::count());
    }

    public function test_legal_page_review_staging_mandatory_protection_and_public_metadata(): void
    {
        $page = Page::where('route_key', 'privacy-policy')->firstOrFail();
        $this->put('/admin/pages/'.$page->id, $this->pagePayload(['slug' => null, 'page_group' => 'legal', 'seo_title' => 'Synthetic policy SEO']))->assertSessionHasNoErrors();
        $this->get('/privacy-policy')->assertNotFound();
        $this->get('/admin/pages/'.$page->id.'/preview')->assertOk()->assertSee('Synthetic policy fixture');
        $data = ['revision_id' => $page->refresh()->current_revision_id, 'confirm' => 'yes', 'notes' => 'Synthetic policy review'];
        $this->post('/admin/pages/'.$page->id.'/actions/publish', $data)->assertSessionHasErrors('reviewed');
        $this->post('/admin/pages/'.$page->id.'/actions/publish', $data + ['reviewed' => 'yes'])->assertSessionHasNoErrors();
        $this->get('/privacy-policy')->assertOk()->assertSee('Synthetic policy SEO');
        $this->put('/admin/pages/'.$page->id, $this->pagePayload(['revision_id' => $page->refresh()->current_revision_id, 'page_group' => 'legal', 'body_sanitized' => '<p>Unpublished replacement policy fixture</p>']))->assertSessionHasNoErrors();
        $this->get('/privacy-policy')->assertSee('Synthetic policy fixture')->assertDontSee('Unpublished replacement policy fixture');
        $this->post('/admin/pages/'.$page->id.'/actions/archive', ['revision_id' => $page->refresh()->current_revision_id, 'confirm' => 'yes', 'notes' => 'Synthetic'])->assertSessionHasErrors('page');
        $this->assertSame(PageStatus::Published, $page->refresh()->status);
    }

    public function test_optional_pages_reserved_routes_empty_publish_and_archival(): void
    {
        $this->post('/admin/pages', $this->pagePayload(['slug' => 'admin']))->assertSessionHasErrors('slug');
        $this->post('/admin/pages', $this->pagePayload(['body_sanitized' => '']))->assertSessionHasNoErrors();
        $page = Page::where('route_key', 'page.synthetic-cms-page')->firstOrFail();
        $this->post('/admin/pages/'.$page->id.'/actions/publish', ['revision_id' => $page->current_revision_id, 'confirm' => 'yes', 'notes' => 'Synthetic'])->assertSessionHasErrors('body_sanitized');
        $page = app(PageCmsService::class)->save($page, $this->pagePayload(['revision_id' => $page->current_revision_id]), $this->owner);
        app(PageCmsService::class)->action($page, 'publish', ['revision_id' => $page->current_revision_id, 'notes' => 'Synthetic'], $this->owner);
        $this->get('/pages/synthetic-cms-page')->assertOk()->assertSee('Synthetic policy fixture');
        $this->get('/pages/synthetic-cms-page?locale=bn')->assertNotFound();
        $this->post('/admin/pages/'.$page->id.'/actions/archive', ['revision_id' => $page->refresh()->current_revision_id, 'confirm' => 'yes', 'notes' => 'Synthetic'])->assertSessionHasNoErrors();
        $this->get('/pages/synthetic-cms-page')->assertNotFound();
        $this->post('/admin/pages/'.$page->id.'/actions/delete', ['revision_id' => $page->refresh()->current_revision_id, 'confirm' => 'yes', 'notes' => 'Synthetic'])->assertSessionHasErrors('page');
    }

    public function test_faq_and_listing_page_copy_changes_reach_public_html(): void
    {
        foreach (['faq', 'search', 'stories', 'latest-news', 'all-news', 'blog.index'] as $key) {
            $page = Page::where('route_key', $key)->firstOrFail();
            $data = $this->pagePayload(['page_group' => $page->page_group, 'slug' => null, 'empty_message' => 'Synthetic empty result message', 'search_placeholder' => 'Synthetic search prompt', 'faq_items' => [['question' => 'Synthetic question?', 'answer' => 'Synthetic answer.']]]);
            $page = app(PageCmsService::class)->save($page, $data, $this->owner);
            app(PageCmsService::class)->action($page, 'publish', ['revision_id' => $page->current_revision_id, 'notes' => 'Synthetic'], $this->owner);
        }
        $this->get('/faq')->assertSee('Synthetic question?')->assertSee('Synthetic answer.');
        $this->get('/search?q=absent')->assertSee('Synthetic empty result message')->assertSee('Synthetic search prompt');
        foreach (['/stories', '/latest-news', '/all-news', '/blog'] as $url) {
            $this->get($url)->assertSee('Synthetic empty result message')->assertSee('Synthetic policy fixture');
        }
    }

    public function test_multilingual_working_copy_is_not_public_until_manually_verified(): void
    {
        $article = $this->publish($this->draft());
        $article = app(ArticleCmsService::class)->save($article, $this->payload(['revision_id' => $article->current_revision_id, 'locale' => 'bn', 'headline' => 'পরীক্ষার সংবাদ', 'slug' => 'পরীক্ষার-সংবাদ', 'body' => '<p>এটি কেবল একটি পরীক্ষার লেখা।</p>', 'correction_reason' => 'Synthetic translation review.']), $this->owner);
        $this->get('/news/'.rawurlencode('পরীক্ষার-সংবাদ').'?locale=bn')->assertNotFound();
        $article = $this->publish($article);
        $this->get('/news/'.rawurlencode('পরীক্ষার-সংবাদ').'?locale=bn')->assertOk()->assertSee('পরীক্ষার সংবাদ');
        $this->get('/news/synthetic-cms-editorial-fixture?locale=en')->assertOk();
        $article->translations()->where('locale', 'bn')->update(['verification_status' => 'pending']);
        $this->get('/news/'.rawurlencode('পরীক্ষার-সংবাদ').'?locale=bn')->assertNotFound();
        $this->get('/all-news?locale=bn')->assertDontSee('পরীক্ষার সংবাদ');
    }

    public function test_admin_search_filters_pagination_and_input_bounds_are_real(): void
    {
        for ($i = 0; $i < 16; $i++) {
            $this->draft(['slug' => 'synthetic-item-'.$i, 'headline' => 'Synthetic item '.$i]);
        }
        $blog = $this->draft(['slug' => 'synthetic-legacy-blog', 'headline' => 'Synthetic legacy blog', 'content_type' => 'blog']);
        $this->get('/admin/news-posts?type=blog')->assertOk()->assertSee('News Post Library')
            ->assertSee('Synthetic item 15')->assertDontSee('Synthetic legacy blog');
        $this->get('/admin/news-posts?page=2')->assertOk()->assertSee('Synthetic item 0');
        $this->get('/admin/news-posts?locale=en&q=Synthetic+item+15')->assertOk()->assertSee('Synthetic item 15');
        $this->get('/admin/news-posts?q=%25')->assertOk()->assertSee('No news posts match');
        $this->getJson('/admin/news-posts?sort=SQL%20INJECTION')->assertUnprocessable();
        $this->getJson('/admin/news-posts?locale=zz')->assertUnprocessable();
        $this->postJson('/admin/news-posts', $this->payload(['content_type' => 'blog']))->assertUnprocessable()
            ->assertJsonValidationErrors('content_type');
        $this->assertDatabaseHas('articles', ['id' => $blog->id, 'content_type' => 'blog']);
        $this->get('/admin/articles')->assertNotFound();
        $this->get('/admin/articles/create')->assertNotFound();
        $this->get('/admin/media')->assertNotFound();
        $this->getJson('/admin/categories?page=-1')->assertUnprocessable();
        $this->getJson('/admin/pages?status=invalid')->assertUnprocessable();
    }

    public function test_minor_formatting_changes_preserve_prior_correction_notice_and_publication_date(): void
    {
        $article = $this->publish($this->draft());
        $article = app(ArticleCmsService::class)->save($article, $this->payload(['revision_id' => $article->current_revision_id, 'correction_reason' => 'Synthetic factual correction.', 'is_significant_correction' => true]), $this->owner);
        $article = $this->publish($article);
        $correctedAt = $article->last_significant_corrected_at->toISOString();
        $publishedAt = $article->published_at->toISOString();
        $this->travel(5)->minutes();
        $article = app(ArticleCmsService::class)->save($article, $this->payload(['revision_id' => $article->current_revision_id, 'body' => '<p><strong>Synthetic formatting change.</strong></p>', 'is_significant_correction' => false]), $this->owner);
        $article = $this->publish($article);
        $this->assertSame($correctedAt, $article->last_significant_corrected_at->toISOString());
        $this->assertSame($publishedAt, $article->published_at->toISOString());
        $this->assertSame('Synthetic factual correction.', $article->correction_reason);
        $this->assertFalse($article->currentRevision->is_significant_correction);
        $this->get('/news/synthetic-cms-editorial-fixture')->assertSee('Synthetic formatting change.')->assertSee('Synthetic factual correction.');
        $this->travelBack();
    }

    public function test_duplicate_generated_slugs_and_malformed_old_input_are_handled_safely(): void
    {
        $this->post('/admin/news-posts', $this->payload(['slug' => '']))->assertSessionHasNoErrors();
        $this->post('/admin/news-posts', $this->payload(['slug' => '']))->assertSessionHasNoErrors();
        $slugs = ArticleTranslation::pluck('slug')->all();
        $this->assertCount(2, array_unique($slugs));
        $this->from('/admin/news-posts/create')->post('/admin/news-posts', $this->payload(['headline' => ['malformed'], 'locale' => ['malformed'], 'sources' => [['retrieved_at' => 'invalid-date']]]))->assertSessionHasErrors(['headline', 'locale']);
        $this->withCookie(config('session.cookie'), session()->getId());
        $rendered = $this->get('/admin/news-posts/create')->assertOk();
        $rendered->assertSee('The form could not be saved.');
        $this->from('/admin/pages/create')->post('/admin/pages', $this->pagePayload(['title' => ['invalid'], 'faq_items' => 'invalid']))->assertSessionHasErrors(['title', 'faq_items']);
        $this->get('/admin/pages/create')->assertOk();
    }

    public function test_offset_timestamps_normalize_to_utc_and_whitespace_cannot_publish(): void
    {
        $payload = $this->payload(['event_occurred_at' => '2026-01-02T18:00:00+06:00', 'body' => '<p>&nbsp; &#160; </p>']);
        $payload['sources'][0]['retrieved_at'] = '2026-01-02T17:00:00+06:00';
        $article = $this->draft($payload);
        $this->assertSame('2026-01-02 12:00:00', $article->event_occurred_at->toDateTimeString());
        $this->assertSame('2026-01-02 11:00:00', $article->sources->first()->retrieved_at->toDateTimeString());
        $this->post('/admin/news-posts/'.$article->id.'/actions/submit', ['revision_id' => $article->current_revision_id, 'confirm' => 'yes'])->assertSessionHasErrors('body');
        $this->assertSame(0, PublicationEvent::count());
    }
}
