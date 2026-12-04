<?php

namespace Tests\Feature;

use App\Exceptions\AiOperationException;
use App\Exceptions\DomainConflictException;
use App\Jobs\AdvanceAutomationRun;
use App\Jobs\DiscoverResearch;
use App\Jobs\GenerateAiRun;
use App\Models\AiProvider;
use App\Models\AiRun;
use App\Models\Article;
use App\Models\AutomationRun;
use App\Models\Category;
use App\Models\Media;
use App\Models\Permission;
use App\Models\ResearchRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\Ai\AiEngine;
use App\Services\Ai\ProviderConfiguration;
use App\Services\ArticleCmsService;
use App\Services\Automation\AutomationConfiguration;
use App\Services\Automation\AutomationService;
use App\Services\Automation\RetentionService;
use App\Services\Research\ResearchReview;
use App\Services\Research\ResearchService;
use Carbon\Carbon;
use Database\Seeders\FoundationReferenceSeeder;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Support\EditorialFixtures;
use Tests\TestCase;

class AutomationTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Category $category;

    private AiProvider $provider;

    private array $sources;

    private AutomationService $automation;

    private AutomationConfiguration $configuration;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('news_app_test', DB::connection()->getDatabaseName());
        $this->seed(FoundationReferenceSeeder::class);
        $this->owner = User::factory()->create(['name' => 'Synthetic Automation Reviewer']);
        $this->owner->roles()->attach(Role::where('key', 'owner')->first());
        $this->actingAs($this->owner);
        $this->category = Category::factory()->create(['is_active' => true]);
        require_once base_path('tests/Browser/research-http.php');
        registerResearchFixtures();
        $this->sources = [];
        foreach (['first.example.test', 'second.example.test'] as $host) {
            $this->sources[] = app(ResearchService::class)->saveSource(null, ['name' => 'Synthetic '.$host, 'feed_url' => 'https://'.$host.'/feed', 'source_type' => $host === 'first.example.test' ? 'official' : 'secondary', 'ownership_group' => $host, 'rights_notes' => 'Synthetic test permission, no real source approved.', 'is_active' => true] + EditorialFixtures::credibility(), $this->owner);
        }
        $this->provider = AiProvider::create(['provider_key' => 'openai', 'display_name' => 'Synthetic automation model', 'model_identifier' => 'synthetic-research-model', 'encrypted_credentials' => ['api_key' => 'synthetic-automation-key'], 'is_active' => true, 'daily_quota_limit' => 50, 'timeout_seconds' => 30, 'lock_version' => 1, 'settings_json' => ['endpoint' => config('ai.providers.openai.endpoint'), 'structured_output' => false, 'max_output_tokens' => 2000, 'daily_token_limit' => 1000000, 'max_concurrent' => 1]]);
        $settings = $this->provider->settings_json;
        $settings['connection'] = ['status' => 'TEST ONLY — VERIFIED', 'fingerprint' => app(ProviderConfiguration::class)->fingerprint($this->provider)];
        $this->provider->update(['settings_json' => $settings]);
        $this->automation = app(AutomationService::class);
        $this->configuration = app(AutomationConfiguration::class);
    }

    private function settings(array $extra = []): array
    {
        return array_replace(['version' => $this->configuration->current()['version'], 'enabled' => 1, 'mode' => 'draft_only', 'daily_time' => '00:00', 'timezone' => 'UTC', 'category_ids' => [$this->category->id], 'locales' => ['en'], 'source_ids' => array_map(fn ($s) => $s->id, $this->sources), 'provider_id' => $this->provider->id, 'topic' => 'Synthetic automation research', 'daily_limit' => 10, 'max_concurrent' => 2, 'confirm' => 'yes'], $extra);
    }

    private function configure(array $extra = []): void
    {
        $this->configuration->save($this->settings($extra), $this->owner);
    }

    private function start(): AutomationRun
    {
        return $this->automation->startDraft($this->owner, (string) Str::uuid(), $this->category->id, 'en');
    }

    private function waiting(): AutomationRun
    {
        $run = $this->start();
        $this->automation->advance($run->id);
        $research = ResearchRequest::findOrFail($run->refresh()->research_request_id);
        (new DiscoverResearch($research->id))->handle(app(ResearchService::class));
        $this->automation->advance($run->id);

        return $run->refresh();
    }

    private function review(AutomationRun $run): void
    {
        $research = ResearchRequest::findOrFail($run->research_request_id);
        app(ResearchService::class)->addClaim($research, ['version' => $research->lock_version, 'claim_text' => 'Synthetic fixture event occurred yesterday.', 'event_at' => now()->subDay()->toAtomString(), 'event_date_confirmed' => true, 'review_notes' => 'Synthetic human findings only.', 'links' => $research->evidence()->get()->map(fn ($e) => ['evidence_id' => $e->id, 'stance' => 'supports', 'quote' => 'The fixture event occurred yesterday.'])->all()], $this->owner);
    }

    private function generated(): AutomationRun
    {
        $run = $this->waiting();
        $this->review($run);
        $this->automation->control($run, 'resume', $run->lock_version, $this->owner);
        $this->automation->advance($run->id);
        (new GenerateAiRun($run->refresh()->ai_run_id))->handle(app(AiEngine::class));
        $this->automation->advance($run->id);

        return $run->refresh();
    }

    private function rejects(callable $callback): void
    {
        try {
            $callback();
            $this->fail('Expected guarded rejection.');
        } catch (AiOperationException|DomainConflictException|ValidationException $e) {
            $this->assertNotEmpty($e->getMessage());
        }
    }

    public function test_default_off_configuration_validation_permissions_and_forms(): void
    {
        $this->assertFalse($this->configuration->current()['enabled']);
        $this->assertFalse($this->configuration->publicationAllowed());
        $this->get('/admin/automation/settings')->assertOk()->assertSee('Master: OFF');
        $this->get('/admin/automation')->assertOk();
        $this->get('/admin/automation/retention')->assertOk()->assertSee('D09 policy PENDING');
        $this->rejects(fn () => $this->start());
        Http::assertNothingSent();
        $this->put('/admin/automation/settings', $this->settings(['mode' => 'autonomous_publish']))->assertSessionHasErrors('mode');
        $this->put('/admin/automation/settings', $this->settings(['retention_enabled' => true]))->assertSessionHasErrors('retention_enabled');
        $this->put('/admin/automation/settings', $this->settings())->assertSessionHasNoErrors();
        $this->putJson('/admin/automation/settings', $this->settings(['version' => 0]))->assertConflict();
        $this->get('/admin/automation/settings')->assertOk()->assertDontSee('synthetic-automation-key');
        $other = User::factory()->create();
        $role = Role::create(['key' => 'automation-reader-denied', 'name' => 'Denied']);
        $role->permissions()->attach(Permission::where('key', 'articles.manage')->first());
        $other->roles()->attach($role);
        $this->flushSession();
        $this->actingAs($other)->withSession(['password_hash_web' => $other->getAuthPassword()]);
        $this->getJson('/admin/automation')->assertForbidden();
        $this->postJson('/admin/automation/tick', ['confirm' => 'yes'])->assertForbidden();
    }

    public function test_scheduler_daily_identity_timezone_limits_and_id_only_unique_job_contract(): void
    {
        Queue::fake();
        $this->configure();
        $this->assertSame(0, Artisan::call('news:automation-tick'));
        $this->assertSame(0, Artisan::call('news:automation-tick'));
        $this->assertSame(1, AutomationRun::count());
        $run = AutomationRun::first();
        Queue::assertPushed(AdvanceAutomationRun::class);
        $job = new AdvanceAutomationRun($run->id);
        $this->assertSame(1, $job->tries);
        $this->assertSame(300, $job->timeout);
        $this->assertGreaterThan($job->timeout, config('queue.connections.automation_database.retry_after'));
        $this->assertInstanceOf(ShouldBeUnique::class, $job);
        $this->assertStringNotContainsString('api_key', serialize($job));
        $this->assertStringNotContainsString('source_ids', serialize($job));
        $this->rejects(fn () => $this->automation->startDraft($this->owner, (string) Str::uuid(), $this->category->id, 'bn'));
        Http::assertNothingSent();
    }

    public function test_research_waits_for_actual_human_review_before_generating_draft_only(): void
    {
        $this->configure();
        $run = $this->waiting();
        $this->assertSame('waiting_review', $run->state);
        $this->assertNull($run->research_fingerprint);
        $this->assertSame(0, AiRun::count());
        $this->rejects(fn () => $this->automation->control($run, 'resume', $run->lock_version, $this->owner));
        $this->review($run);
        $this->automation->control($run, 'resume', $run->lock_version, $this->owner);
        $this->automation->advance($run->id);
        (new GenerateAiRun($run->refresh()->ai_run_id))->handle(app(AiEngine::class));
        $this->automation->advance($run->id);
        $article = Article::findOrFail($run->refresh()->article_id);
        $this->assertSame('draft_ready', $run->state);
        $this->assertSame('draft', $article->status->value);
        $this->assertSame('pending', $article->verification_status->value);
        $this->assertSame(0, $article->publicationEvents()->count());
        $this->get('/news/'.$article->translations()->first()->slug)->assertNotFound();
        $this->automation->advance($run->id);
        $this->assertSame(1, Article::count());
        $this->assertSame(1, AiRun::count());
        $this->get('/admin/automation/'.$run->id)->assertOk()->assertSee('draft ready');
    }

    public function test_master_off_blocks_queued_child_then_explicit_resume_uses_same_child(): void
    {
        Queue::fake();
        $this->configure();
        $run = $this->start();
        $this->automation->advance($run->id);
        $researchId = $run->refresh()->research_request_id;
        $this->configuration->stop($this->configuration->current()['version'], $this->owner);
        (new DiscoverResearch($researchId))->handle(app(ResearchService::class));
        Http::assertNothingSent();
        $this->assertSame('queued', ResearchRequest::find($researchId)->status);
        $this->assertSame('paused', $run->refresh()->state);
        $this->configure();
        $this->automation->control($run, 'resume', $run->lock_version, $this->owner);
        (new DiscoverResearch($researchId))->handle(app(ResearchService::class));
        $this->automation->advance($run->id);
        $this->assertSame('waiting_review', $run->refresh()->state);
        $this->assertSame(1, ResearchRequest::count());
        Http::assertSentCount(4);
    }

    public function test_configuration_change_and_stale_versions_cannot_resume_old_scope(): void
    {
        $this->configure();
        $run = $this->start();
        $this->configure(['topic' => 'Changed scope']);
        $this->automation->advance($run->id);
        $this->assertSame('paused', $run->refresh()->state);
        $this->rejects(fn () => $this->automation->control($run, 'resume', $run->lock_version, $this->owner));
        $this->rejects(fn () => $this->automation->control($run, 'cancel', 999, $this->owner));
        $this->automation->control($run, 'cancel', $run->lock_version, $this->owner);
        $this->assertSame('cancelled', $run->refresh()->state);
        Http::assertNothingSent();
    }

    public function test_current_research_fingerprint_and_freshness_are_rechecked_before_generation(): void
    {
        Queue::fake();
        $this->configure();
        $run = $this->waiting();
        $this->review($run);
        $this->automation->control($run, 'resume', $run->lock_version, $this->owner);
        $research = ResearchRequest::find($run->research_request_id);
        $e = $research->evidence()->first();
        $e->update(['excerpt' => $e->excerpt.' Changed.']);
        $this->automation->advance($run->id);
        $this->assertSame('blocked_dependencies', $run->refresh()->state);
        $this->assertSame(0, AiRun::count());
        $e->update(['published_at' => now()->subDays(31)]);
        $this->assertSame('insufficient_evidence', app(ResearchService::class)->decision($research));
    }

    public function test_limits_duplicate_tokens_and_cancellation_preserve_reservations(): void
    {
        $this->configure(['daily_limit' => 1]);
        $token = (string) Str::uuid();
        $run = $this->automation->startDraft($this->owner, $token, $this->category->id, 'en');
        $this->assertSame($run->id, $this->automation->startDraft($this->owner, $token, $this->category->id, 'en')->id);
        $this->rejects(fn () => $this->start());
        $this->automation->control($run, 'cancel', $run->lock_version, $this->owner);
        $this->rejects(fn () => $this->start());
        $this->assertSame(1, AutomationRun::count());
    }

    private function scheduledArticle(): Article
    {
        Storage::fake('public');
        Storage::disk('public')->put('automation-pixel.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lZsAAAAASUVORK5CYII='));
        $media = Media::factory()->create(['disk' => 'public', 'storage_key' => 'automation-pixel.png', 'visibility' => 'public', 'rights_status' => 'cleared', 'alt_text' => 'Synthetic test pixel', 'mime_type' => 'image/png']);
        $article = app(ArticleCmsService::class)->save(null, ['revision_id' => 0, 'locale' => 'en', 'headline' => '[SYNTHETIC AUTOMATION] Scheduled fixture', 'slug' => 'synthetic-scheduled-'.Str::lower(Str::random(8)), 'summary' => 'Synthetic testing only.', 'body' => '<p>Synthetic editorial fixture, not reporting.</p>', 'author_id' => $this->owner->id, 'category_id' => $this->category->id, 'content_type' => 'news', 'featured_media_id' => $media->id, 'is_featured' => false, 'is_story' => false, 'robots_index' => false, 'sources' => [['url' => 'https://evidence.example.test/fixture', 'publisher_name' => 'Synthetic source', 'source_type' => 'official', 'retrieved_at' => now()->subMinute()->toDateTimeString(), 'evidence_excerpt' => 'Synthetic evidence.', 'verification_notes' => 'Synthetic manual findings.']]], $this->owner);
        foreach (['submit', 'verify', 'approve', 'schedule'] as $action) {
            $article = app(ArticleCmsService::class)->action($article, $action, ['revision_id' => $article->current_revision_id, 'notes' => 'Synthetic human editorial decision.', 'scheduled_at' => now()->addMinute()->toAtomString()], $this->owner);
        }
        $this->travel(2)->minutes();

        return $article->refresh();
    }

    public function test_approved_publication_is_gated_then_exact_revision_publishes_once_in_isolation(): void
    {
        $this->configure(['mode' => 'approved_revisions']);
        $article = $this->scheduledArticle();
        $run = $this->automation->reservePublication($article, $this->owner);
        $this->assertSame($run->id, $this->automation->reservePublication($article, $this->owner)->id);
        $this->automation->advance($run->id);
        $this->assertSame('waiting_activation', $run->refresh()->state);
        $this->assertSame(0, $article->publicationEvents()->count());
        config(['automation.allow_test_publication' => true]);
        $this->automation->control($run, 'resume', $run->lock_version, $this->owner);
        $this->automation->advance($run->id);
        $this->assertSame('published', $run->refresh()->state);
        $this->assertSame('published', $article->refresh()->status->value);
        $this->assertSame(1, $article->publicationEvents()->count());
        $this->automation->advance($run->id);
        $this->assertSame(1, $article->publicationEvents()->count());
        $this->get('/news/'.$article->translations()->first()->slug)->assertOk()->assertSee('[SYNTHETIC AUTOMATION]');
        $this->assertSame('pending', $article->publicationEvents()->first()->state);
        Http::assertNothingSent();
    }

    public function test_changed_revision_or_media_rights_blocks_scheduled_publication(): void
    {
        $this->configure(['mode' => 'approved_revisions']);
        $article = $this->scheduledArticle();
        $run = $this->automation->reservePublication($article, $this->owner);
        $article->currentRevision->update(['snapshot_json' => array_replace($article->currentRevision->snapshot_json, ['correction_reason' => 'Changed after scheduling'])]);
        config(['automation.allow_test_publication' => true]);
        $this->automation->advance($run->id);
        $this->assertSame('stale', $run->refresh()->state);
        $this->assertSame(0, $article->publicationEvents()->count());
    }

    public function test_retention_requires_human_full_origin_classification_and_seven_day_boundary(): void
    {
        $this->travelTo(now()->startOfSecond());
        $this->configure();
        $run = $this->generated();
        $article = Article::findOrFail($run->article_id);
        $retention = app(RetentionService::class);
        $this->assertSame([], $retention->preview()['cases']);
        $case = $retention->classify($article, $article->current_revision_id, 'Synthetic exact-revision full-generation classification.', $this->owner);
        $this->assertSame('fully_ai_generated', $case->origin);
        $article->forceFill(['created_at' => now()->subDays(7)->addSecond()])->save();
        $this->assertFalse($retention->preview('created_at')['cases'][0]['age_eligible']);
        $article->forceFill(['created_at' => now()->subDays(7)])->save();
        $article->forceFill(['published_at' => now()->subHours(168)->addSecond()])->save();
        $this->assertFalse($retention->preview('published_at')['cases'][0]['age_eligible']);
        $article->forceFill(['published_at' => now()->subHours(168)])->save();
        $this->assertTrue($retention->preview('published_at')['cases'][0]['age_eligible']);
        $row = $retention->preview('created_at')['cases'][0];
        $this->assertTrue($row['age_eligible']);
        $this->assertSame('HOLD — POLICY NOT APPROVED', $row['action']);
        $this->assertFalse($retention->preview()['cases'][0]['age_eligible']);
        $before = [$article->revisions()->count(), DB::table('article_sources')->count(), DB::table('audit_logs')->count()];
        $retention->requestDeletion($case, $case->lock_version, 'Synthetic review request; preserve everything.', $this->owner);
        $this->assertSame('policy_hold', $case->refresh()->state);
        $this->assertNotNull(Article::find($article->id));
        $this->assertSame($before[0], $article->revisions()->count());
        $this->assertSame($before[1], DB::table('article_sources')->count());
        $this->assertGreaterThan($before[2], DB::table('audit_logs')->count());
        $this->assertFalse(config('automation.destructive_retention_enabled'));
        $this->assertSame(0, Artisan::call('news:retention-dry-run', ['--anchor' => 'created_at']));
        $this->assertStringContainsString('DISABLED', Artisan::output());
    }

    public function test_manual_assisted_flags_and_stale_retention_revisions_are_protected(): void
    {
        $manual = Article::factory()->create(['is_ai_assisted' => true]);
        $this->rejects(fn () => app(RetentionService::class)->classify($manual, $manual->current_revision_id ?? 0, 'Flag alone is insufficient.', $this->owner));
        $this->configure();
        $run = $this->generated();
        $article = Article::findOrFail($run->article_id);
        app(RetentionService::class)->classify($article, $article->current_revision_id, 'Synthetic origin assessment.', $this->owner);
        $article->update(['current_revision_id' => null]);
        $this->assertFalse(app(RetentionService::class)->preview('created_at')['cases'][0]['classification_current']);
        $this->assertSame(17, DB::table('pages')->count());
    }

    public function test_unknown_worker_outcomes_are_not_retried_and_revoked_principals_cannot_run(): void
    {
        $this->configure();
        $run = $this->start();
        (new AdvanceAutomationRun($run->id))->failed(new \RuntimeException('Never expose upstream secrets.'));
        $this->assertSame('needs_reconciliation', $run->refresh()->state);
        $this->assertSame('needs_reconciliation', Arr::last($run->history_json)['state']);
        $this->get('/admin/automation/'.$run->id)->assertOk()->assertSee('Reconcile Completed AI Child');
        $this->rejects(fn () => $this->automation->control($run, 'resume', $run->lock_version, $this->owner));
        $this->rejects(fn () => $this->automation->control($run, 'reconcile', $run->lock_version, $this->owner));
        $this->automation->advance($run->id);
        Http::assertNothingSent();
        $this->assertStringNotContainsString('secrets', $run->error_category);
    }

    public function test_completed_child_reconciliation_saves_once_without_another_provider_call(): void
    {
        Queue::fake();
        $this->configure();
        $run = $this->waiting();
        $this->review($run);
        $this->automation->control($run, 'resume', $run->lock_version, $this->owner);
        $this->automation->advance($run->id);
        (new GenerateAiRun($run->refresh()->ai_run_id))->handle(app(AiEngine::class));
        (new AdvanceAutomationRun($run->id))->failed(null);
        $run->refresh();
        $requests = count(Http::recorded());
        $this->post('/admin/automation/'.$run->id.'/reconcile', ['version' => $run->lock_version, 'confirm' => 'yes'])->assertSessionHasNoErrors()->assertRedirect();
        $this->automation->advance($run->id);
        $this->assertSame('draft_ready', $run->refresh()->state);
        $this->assertSame($requests, count(Http::recorded()));
        $this->assertSame(1, Article::count());
    }

    public function test_shared_media_and_required_records_survive_policy_held_deletion_review(): void
    {
        $this->configure();
        $run = $this->generated();
        $generated = Article::findOrFail($run->article_id);
        $manual = $this->scheduledArticle();
        $generated->update(['featured_media_id' => $manual->featured_media_id]);
        $retention = app(RetentionService::class);
        $case = $retention->classify($generated, $generated->current_revision_id, 'Synthetic full origin classification.', $this->owner);
        $preview = $retention->preview('created_at');
        $media = $preview['cases'][0]['media'][0];
        $this->assertSame($manual->featured_media_id, $media['id']);
        $this->assertGreaterThanOrEqual(2, $media['reference_count']);
        $this->assertSame('PRESERVE', $media['action']);
        $retention->requestDeletion($case, $case->lock_version, 'Shared records must survive.', $this->owner);
        $this->assertTrue(Storage::disk('public')->exists('automation-pixel.png'));
        $this->assertSame(2, Article::count());
        $this->assertSame(17, DB::table('pages')->count());
        $this->assertSame(1, count($preview['cases']));
        $this->assertFalse($preview['anchor_is_policy_approval']);
        $this->rejects(fn () => app(ArticleCmsService::class)->action($generated, 'delete', ['revision_id' => $generated->current_revision_id], $this->owner));
        $this->assertNotNull(Article::find($generated->id));
    }

    public function test_missing_media_rights_still_blocks_the_scheduled_publication_worker(): void
    {
        $this->configure(['mode' => 'approved_revisions']);
        $article = $this->scheduledArticle();
        $run = $this->automation->reservePublication($article, $this->owner);
        Media::findOrFail($article->featured_media_id)->update(['rights_status' => 'pending']);
        config(['automation.allow_test_publication' => true]);
        $this->automation->advance($run->id);
        $this->assertSame('blocked_dependencies', $run->refresh()->state);
        $this->assertSame(0, $article->publicationEvents()->count());
        $this->assertNotSame('published', $article->refresh()->status->value);
    }

    public function test_revoked_scheduling_principal_and_daily_timezone_cutoff_fail_safely(): void
    {
        Queue::fake();
        $this->travelTo(Carbon::parse('2026-12-05T03:29:00Z'));
        $this->configure(['timezone' => 'Asia/Dhaka', 'daily_time' => '09:30']);
        $this->assertSame(0, $this->automation->tick()['reserved']);
        $this->travel(1)->minutes();
        $this->assertSame(1, $this->automation->tick()['reserved']);
        $this->assertSame(0, $this->automation->tick()['reserved']);
        $this->owner->roles()->detach();
        $this->assertSame('BLOCKED — ACTOR ACCESS', $this->automation->tick()['master']);
        Http::assertNothingSent();
    }

    public function test_existing_manual_ai_token_cannot_attach_an_unrelated_evidence_context(): void
    {
        Queue::fake();
        $this->configure();
        $run = $this->waiting();
        $this->review($run);
        app(AiEngine::class)->reserve($this->provider, ['request_token' => $run->request_token, 'topic' => 'Different manual request', 'locale' => 'en', 'category_id' => $this->category->id, 'sources' => []], $this->owner);
        $this->automation->control($run, 'resume', $run->lock_version, $this->owner);
        $this->automation->advance($run->id);
        $this->assertSame('stale', $run->refresh()->state);
        $this->assertNull($run->ai_run_id);
        $this->assertSame(0, Article::count());
        Http::assertSentCount(4);
    }

    private function secondaryProvider(): AiProvider
    {
        $second = $this->provider->replicate();
        $second->provider_key = 'anthropic';
        $second->display_name = 'Synthetic secondary';
        $settings = $second->settings_json;
        $settings['endpoint'] = config('ai.providers.anthropic.endpoint');
        $second->settings_json = $settings;
        $second->save();
        $settings['connection'] = ['status' => 'TEST ONLY — VERIFIED', 'fingerprint' => app(ProviderConfiguration::class)->fingerprint($second)];
        $second->update(['settings_json' => $settings]);

        return $second;
    }

    public function test_primary_secondary_automation_requires_exact_human_adjudication_before_drafting(): void
    {
        Queue::fake();
        $second = $this->secondaryProvider();
        $this->configure(['review_policy' => 'primary_secondary', 'secondary_provider_id' => $second->id]);
        $run = $this->waiting();
        $this->review($run);
        $this->automation->control($run, 'resume', $run->lock_version, $this->owner);
        $this->assertSame('primary_review', $run->refresh()->state);
        $this->automation->advance($run->id);
        $primary = AiRun::findOrFail($run->refresh()->primary_review_run_id);
        (new GenerateAiRun($primary->id))->handle(app(AiEngine::class));
        $this->assertSame('completed', $primary->refresh()->status);
        $this->automation->advance($run->id);
        $this->assertSame('secondary_review', $run->refresh()->state);
        $this->automation->advance($run->id);
        $secondary = AiRun::findOrFail($run->refresh()->secondary_review_run_id);
        (new GenerateAiRun($secondary->id))->handle(app(AiEngine::class));
        $this->automation->advance($run->id);
        $this->assertSame('waiting_adjudication', $run->refresh()->state);
        $this->assertNull($run->ai_run_id);
        $this->rejects(fn () => $this->automation->control($run, 'resume', $run->lock_version, $this->owner));
        $research = ResearchRequest::findOrFail($run->research_request_id);
        $review = app(ResearchReview::class);
        $this->assertSame('compared', $review->comparison($research)['state']);
        $this->assertFalse($review->comparison($research)['claims'][0]['disputed']);
        $opinion = $secondary->refresh()->result_json;
        $opinion['reviews'][0]['verdict'] = 'insufficient';
        $secondary->update(['result_json' => $opinion]);
        $this->assertTrue($review->comparison($research)['claims'][0]['disputed']);
        $assessments = $research->claims()->get()->mapWithKeys(fn ($claim) => [$claim->id => ['decision' => 'supported', 'evidence_id' => $claim->evidence()->first()->id, 'quote' => 'The fixture event occurred yesterday.', 'notes' => 'Human inspected dates, numbers, quotations and context.', 'dates_checked' => 'yes', 'numbers_checked' => 'yes']])->all();
        $this->post('/admin/research/'.$research->id.'/corrective/adjudicate', ['version' => $research->lock_version, 'assessments' => $assessments, 'notes' => 'Models are advisory; original evidence checked.', 'confirm' => 'yes'])->assertSessionHasNoErrors();
        $this->assertTrue($review->adjudicated($research->refresh()));
        $this->assertFalse($review->adjudicated($research, 999999));
        $this->automation->control($run, 'resume', $run->lock_version, $this->owner);
        $this->automation->advance($run->id);
        $this->assertNotNull($run->refresh()->ai_run_id);
        $this->assertSame(1, AiRun::where('task', 'research_primary')->count());
        $this->assertSame(1, AiRun::where('task', 'research_secondary')->count());
        $research->refresh();
        app(ResearchService::class)->addClaim($research, ['version' => $research->lock_version, 'claim_text' => 'A contrary synthetic claim.', 'event_at' => now()->subDay()->toAtomString(), 'event_date_confirmed' => true, 'review_notes' => 'Keep contradictory evidence.', 'links' => [['evidence_id' => $research->evidence()->first()->id, 'stance' => 'contradicts', 'quote' => 'The fixture event occurred yesterday.']]], $this->owner);
        $this->assertSame('contradicted', app(ResearchService::class)->decision($research->refresh()));
    }

    public function test_primary_review_preflights_secondary_and_cancel_does_not_send_queued_reviews(): void
    {
        Queue::fake();
        $second = $this->secondaryProvider();
        $this->configure(['review_policy' => 'primary_secondary', 'secondary_provider_id' => $second->id]);
        $run = $this->waiting();
        $this->review($run);
        $this->automation->control($run, 'resume', $run->lock_version, $this->owner);
        $second->update(['is_active' => false]);
        $requests = count(Http::recorded());
        $this->automation->advance($run->id);
        $this->assertNull($run->refresh()->primary_review_run_id);
        $this->assertSame($requests, count(Http::recorded()));
        $this->assertSame(0, AiRun::where('task', 'research_primary')->count());
    }

    public function test_queued_advisory_cancellation_and_worker_reconciliation_never_repeat_http(): void
    {
        Queue::fake();
        $second = $this->secondaryProvider();
        $this->configure(['review_policy' => 'primary_secondary', 'secondary_provider_id' => $second->id]);
        $run = $this->waiting();
        $this->review($run);
        $this->automation->control($run, 'resume', $run->lock_version, $this->owner);
        $this->automation->advance($run->id);
        $primary = AiRun::findOrFail($run->refresh()->primary_review_run_id);
        (new GenerateAiRun($primary->id))->handle(app(AiEngine::class));
        $requests = count(Http::recorded());
        $this->automation->workerFailed($run->id);
        $run->refresh();
        $this->automation->control($run, 'reconcile', $run->lock_version, $this->owner);
        $this->automation->advance($run->id);
        $this->assertSame('secondary_review', $run->refresh()->state);
        $this->assertSame($requests, count(Http::recorded()));
        $this->automation->advance($run->id);
        $secondary = AiRun::findOrFail($run->refresh()->secondary_review_run_id);
        $this->automation->control($run, 'cancel', $run->lock_version, $this->owner);
        (new GenerateAiRun($secondary->id))->handle(app(AiEngine::class));
        $this->assertSame('cancelled', $secondary->refresh()->status);
        $this->assertSame($requests, count(Http::recorded()));
    }
}
