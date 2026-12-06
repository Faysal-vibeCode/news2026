<?php

namespace Tests\Feature;

use App\Exceptions\AiOperationException;
use App\Exceptions\DomainConflictException;
use App\Models\AiProvider;
use App\Models\Article;
use App\Models\Category;
use App\Models\EditorialCheck;
use App\Models\Media;
use App\Models\Permission;
use App\Models\ResearchRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\Ai\AiEngine;
use App\Services\Ai\GeneratedFactValidator;
use App\Services\Ai\ProviderConfiguration;
use App\Services\ArticleCmsService;
use App\Services\Automation\RetentionService;
use App\Services\EditorialValidationService;
use App\Services\Research\ClaimExtraction;
use App\Services\Research\DuplicateCandidateIndex;
use App\Services\Research\DuplicateDetector;
use App\Services\Research\ResearchService;
use App\Services\Research\SourceCredibility;
use Database\Seeders\FoundationReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Support\EditorialFixtures;
use Tests\TestCase;

class EditorialValidationTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Category $category;

    private EditorialValidationService $validation;

    private string $evidence = 'Dhaka opened 10 schools. Mina attended in Dhaka. The findings are preliminary.';

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('news_app_test', DB::connection()->getDatabaseName());
        $this->seed(FoundationReferenceSeeder::class);
        $this->owner = User::factory()->create();
        $this->owner->roles()->attach(Role::where('key', 'owner')->first());
        $this->actingAs($this->owner);
        $this->category = Category::factory()->create(['is_active' => true]);
        $this->validation = app(EditorialValidationService::class);
        Storage::fake('public');
        Storage::disk('public')->put('editorial-fixture.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lZsAAAAASUVORK5CYII='));
        require_once base_path('tests/Browser/research-http.php');
        registerResearchFixtures();
    }

    private function input(array $extra = []): array
    {
        return array_replace(['revision_id' => 0, 'locale' => 'en', 'author_id' => $this->owner->id, 'category_id' => $this->category->id, 'content_type' => 'news', 'headline' => 'Dhaka opened 10 schools.', 'slug' => 'synthetic-'.Str::lower(Str::random(10)), 'summary' => 'Mina attended in Dhaka.', 'body' => '<p>Dhaka opened 10 schools.</p>', 'seo_title' => 'Dhaka opened 10 schools.', 'seo_description' => 'Mina attended in Dhaka.', 'featured_media_id' => (Media::where('storage_key', 'editorial-fixture.png')->first() ?? Media::factory()->create(['disk' => 'public', 'storage_key' => 'editorial-fixture.png', 'mime_type' => 'image/png', 'visibility' => 'public', 'rights_status' => 'cleared', 'alt_text' => 'Synthetic illustration']))->id, 'is_featured' => false, 'is_story' => false, 'robots_index' => false, 'sources' => [['url' => 'https://first.example.test/story', 'publisher_name' => 'Synthetic first source', 'source_type' => 'official', 'retrieved_at' => now()->subHour()->toAtomString(), 'evidence_excerpt' => $this->evidence, 'verification_notes' => 'Actual synthetic human findings.']]], $extra);
    }

    private function article(array $extra = []): Article
    {
        $article = app(ArticleCmsService::class)->save(null, $this->input($extra), $this->owner);
        $article->update(['is_ai_assisted' => true]);

        return $article;
    }

    public function test_quality_warnings_are_private_and_do_not_change_exact_revision_review(): void
    {
        $article = $this->article([
            'summary' => 'Dhaka opened 10 schools.',
            'body' => '<h4>Schools</h4><p>Dhaka opened 10 schools. <a href="/news/unpublished-target">Read more</a></p>',
        ]);
        $revision = $article->currentRevision->snapshot_json;
        $check = $this->validation->record($article, $this->owner);
        $this->get(route('admin.articles.validation', $article))
            ->assertOk()
            ->assertSee('Use a clear headline and a summary')
            ->assertSee('Check heading order')
            ->assertSee('Use descriptive link text')
            ->assertSee('An internal link has an unavailable destination');
        $this->assertSame($revision, $article->fresh()->currentRevision->snapshot_json);
        $this->assertSame($check->lock_version, $check->fresh()->lock_version);
        $this->assertSame($check->content_hash, $check->fresh()->content_hash);
        $this->actingAs(User::factory()->create())->getJson(route('admin.articles.validation', $article))->assertForbidden();
        $this->get('/news/'.$article->translations()->value('slug'))->assertNotFound();
    }

    private function assessments(EditorialCheck $check): array
    {
        return collect($check->report_json['claims'])->mapWithKeys(fn ($c) => [$c['key'] => ['decision' => 'supported', 'source_reference' => 'S1', 'quote' => $this->evidence, 'notes' => 'Synthetic human inspected names, numbers, date, location, context and attribution.', 'advisory_disagreement_resolved' => 'yes']])->all();
    }

    private function rejects(callable $fn): void
    {
        try {
            $fn();
            $this->fail('Expected protected rejection.');
        } catch (AiOperationException|DomainConflictException|ValidationException $e) {
            $this->assertNotEmpty($e->getMessage());
        }
    }

    private function provider(): AiProvider
    {
        $p = AiProvider::create(['provider_key' => 'openai', 'display_name' => 'Synthetic factual checker', 'model_identifier' => 'synthetic-research-model', 'encrypted_credentials' => ['api_key' => 'synthetic-fixture-key'], 'is_active' => true, 'daily_quota_limit' => 30, 'timeout_seconds' => 30, 'lock_version' => 1, 'settings_json' => ['endpoint' => config('ai.providers.openai.endpoint'), 'structured_output' => false, 'max_output_tokens' => 2000, 'daily_token_limit' => 1000000, 'max_concurrent' => 1]]);
        $settings = $p->settings_json;
        $settings['connection'] = ['status' => 'TEST ONLY — VERIFIED', 'fingerprint' => app(ProviderConfiguration::class)->fingerprint($p)];
        $p->update(['settings_json' => $settings]);

        return $p;
    }

    private function research(): ResearchRequest
    {
        $s = app(ResearchService::class)->saveSource(null, ['name' => 'Synthetic source', 'feed_url' => 'https://first.example.test/feed', 'source_type' => 'official', 'ownership_group' => 'first', 'rights_notes' => 'Synthetic permission only.', 'is_active' => true] + EditorialFixtures::credibility(), $this->owner);
        $r = app(ResearchService::class)->reserve(['topic' => 'Synthetic event', 'locale' => 'en', 'source_ids' => [$s->id], 'request_token' => (string) Str::uuid()], $this->owner);
        app(ResearchService::class)->execute($r->id);

        return $r->refresh();
    }

    public function test_source_rubric_is_transparent_and_missing_findings_never_become_approved_scores(): void
    {
        $service = app(SourceCredibility::class);
        $this->assertFalse($service->eligible($service->assess([], $this->owner)));
        $review = $service->assess(EditorialFixtures::credibility(), $this->owner);
        $this->assertTrue($service->eligible($review));
        $this->assertArrayNotHasKey('score', $review);
        $this->post('/admin/research/sources', ['name' => 'Missing rubric', 'feed_url' => 'https://second.example.test/feed', 'source_type' => 'secondary', 'ownership_group' => 'second', 'rights_notes' => 'Synthetic rights.', 'is_active' => true, 'confirm' => 'yes'])->assertSessionHasErrors('credibility_identity');
    }

    public function test_extraction_runs_through_existing_engine_and_never_creates_human_findings(): void
    {
        $r = $this->research();
        $p = $this->provider();
        $context = app(ClaimExtraction::class)->context($r);
        $run = app(AiEngine::class)->reserve($p, ['request_token' => (string) Str::uuid(), 'locale' => 'en', 'extraction_context' => $context], $this->owner, 'research_extract');
        app(AiEngine::class)->execute($run->id);
        $this->assertSame('completed', $run->refresh()->status);
        $this->assertSame('unverified_suggestions', $run->result_json['authority']);
        $this->assertSame(0, $r->claims()->count());
        $this->get('/admin/ai/runs/'.$run->id)->assertOk()->assertSee('Unverified extracted claim suggestions');
        $this->rejects(fn () => app(ClaimExtraction::class)->validate(json_encode(['claims' => [['claim_text' => 'Invented claim', 'evidence_id' => 999999, 'quote' => 'Made up']]]), $context));
    }

    public function test_bounded_additional_research_preserves_provenance_and_cannot_loop_or_repeat_import(): void
    {
        Queue::fake();
        $r = $this->research();
        $service = app(ResearchService::class);
        $child = $service->additionalResearch($r, $r->lock_version, 'Inspect disputed synthetic claim.', $this->owner);
        $this->rejects(fn () => $service->additionalResearch($r->refresh(), $r->lock_version, 'Repeated.', $this->owner));
        $service->execute($child->id);
        $child->refresh();
        $this->assertSame($r->id, $child->report_json['additional_parent_id']);
        $this->rejects(fn () => $service->additionalResearch($child, $child->lock_version, 'Recursive.', $this->owner));
        $service->attachAdditional($r, $r->lock_version, $this->owner);
        $this->assertSame(1, $r->evidence()->count());
        $this->rejects(fn () => $service->attachAdditional($r->refresh(), $r->lock_version, $this->owner));
    }

    public function test_all_generated_fields_translations_entities_and_metadata_need_exact_human_assessment(): void
    {
        $a = $this->article();
        $check = $this->validation->record($a, $this->owner);
        $this->assertSame(5, count($check->report_json['claims']));
        $this->assertContains('seo_description', array_column($check->report_json['claims'], 'field'));
        $this->rejects(fn () => $this->validation->guard($a, app(ArticleCmsService::class)->workingCopy($a)));
        $this->rejects(fn () => $this->validation->assess($a, $check->lock_version, [], [], 'Incomplete.', $this->owner));
        $this->get('/admin/news-posts/'.$a->id.'/validation')->assertOk()->assertSee('Exact Revision Validation');
        $this->post('/admin/news-posts/'.$a->id.'/validation/assess', ['revision_id' => $a->current_revision_id, 'version' => $check->lock_version, 'claims' => $this->assessments($check), 'notes' => 'Human inspected every segment.', 'confirm' => 'yes'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('reviewed', $check->refresh()->status);
        $this->validation->guard($a, app(ArticleCmsService::class)->workingCopy($a));
        $copy = app(ArticleCmsService::class)->workingCopy($a);
        $copy['translations']['bn'] = ['headline' => 'ঢাকায় ২০টি স্কুল চালু হয়েছে।'];
        $report = app(GeneratedFactValidator::class)->analyze($copy);
        $this->assertSame('blocked', $report['status']);
        $this->assertContains('bn', array_column($report['claims'], 'locale'));
    }

    public function test_wrong_numbers_dates_quotes_and_unresolved_assessments_block_publication(): void
    {
        $a = $this->article(['headline' => 'Dhaka opened 100 schools.']);
        $check = $this->validation->record($a, $this->owner);
        $this->assertSame('blocked', $check->report_json['status']);
        $this->rejects(fn () => $this->validation->assess($a, $check->lock_version, $this->assessments($check), [], 'Attempt wrong number.', $this->owner));
        $rows = $this->assessments($check);
        foreach ($rows as &$row) {
            $row['decision'] = 'unresolved';
        }unset($row);
        $check = $this->validation->assess($a, $check->lock_version, $rows, [], 'Insufficient evidence.', $this->owner);
        $this->assertSame('unresolved', $check->status);
        $this->rejects(fn () => app(ArticleCmsService::class)->action($a, 'submit', ['revision_id' => $a->current_revision_id, 'notes' => 'Must block.'], $this->owner));
    }

    public function test_lifecycle_revisions_reuse_identical_material_review_but_real_edits_invalidate_it(): void
    {
        $a = $this->article();
        $check = $this->validation->record($a, $this->owner);
        $this->validation->assess($a, $check->lock_version, $this->assessments($check), [], 'Exact review.', $this->owner);
        $old = $a->current_revision_id;
        $a = app(ArticleCmsService::class)->action($a, 'submit', ['revision_id' => $old, 'notes' => 'Submit reviewed content.'], $this->owner);
        $this->assertNotSame($old, $a->current_revision_id);
        $this->assertSame('reviewed', EditorialCheck::where('article_revision_id', $a->current_revision_id)->value('status'));
        $context = $this->validation->context($a);
        $a = app(ArticleCmsService::class)->save($a, $this->input(['revision_id' => $a->current_revision_id, 'headline' => 'Dhaka opened 11 schools.']), $this->owner);
        $this->rejects(fn () => $this->validation->assertContext($context));
        $this->rejects(fn () => $this->validation->guard($a, app(ArticleCmsService::class)->workingCopy($a)));
    }

    public function test_sensitive_and_breaking_news_need_a_distinct_human_risk_reviewer(): void
    {
        $this->evidence = 'The findings are preliminary.';
        $a = $this->article(['headline' => $this->evidence, 'summary' => $this->evidence, 'body' => '<p>'.$this->evidence.'</p>', 'seo_title' => $this->evidence, 'seo_description' => $this->evidence]);
        $check = $this->validation->record($a, $this->owner);
        $this->assertContains('developing', $check->report_json['risk_tags']);
        $check = $this->validation->assess($a, $check->lock_version, $this->assessments($check), [], 'Preliminary findings preserved.', $this->owner);
        $this->rejects(fn () => $this->validation->riskEndorsement($a, $check->lock_version, 'Self endorsement.', $this->owner));
        $this->rejects(fn () => $this->validation->guard($a, app(ArticleCmsService::class)->workingCopy($a)));
        $second = User::factory()->create();
        $second->roles()->attach(Role::where('key', 'owner')->first());
        $this->validation->riskEndorsement($a, $check->lock_version, 'Independent human review of uncertainty.', $second);
        $this->validation->guard($a, app(ArticleCmsService::class)->workingCopy($a));
        $second->roles()->detach();
        $this->rejects(fn () => $this->validation->guard($a, app(ArticleCmsService::class)->workingCopy($a)));
    }

    public function test_semantic_advisory_reuses_engine_and_requires_explicit_human_disagreement_resolution(): void
    {
        $a = $this->article();
        $check = $this->validation->record($a, $this->owner);
        $p = $this->provider();
        $context = $this->validation->context($a);
        $run = app(AiEngine::class)->reserve($p, ['locale' => 'en', 'request_token' => (string) Str::uuid(), 'article_context' => $context], $this->owner, 'article_check');
        app(AiEngine::class)->execute($run->id);
        $this->assertSame('completed', $run->refresh()->status);
        $check->refresh();
        $this->assertSame('needs_review', $check->status);
        $this->assertSame('advisory_only', $check->advisory_json['authority']);
        $rows = $this->assessments($check);
        foreach ($rows as &$row) {
            unset($row['advisory_disagreement_resolved']);
        }unset($row);
        $this->rejects(fn () => $this->validation->assess($a, $check->lock_version, $rows, [], 'Ignore contrary model.', $this->owner));
        $this->validation->assess($a, $check->lock_version, $this->assessments($check), [], 'Evidence resolves synthetic insufficient opinion.', $this->owner);
        $this->get('/admin/ai/runs/'.$run->id)->assertOk()->assertSee('Advisory exact revision fact review');
        $this->rejects(fn () => app(AiEngine::class)->saveDraft($run, $this->owner));
        $bad = ['reviews' => [['claim_key' => 'invented', 'verdict' => 'supports', 'source_references' => ['S99'], 'notes' => 'Unsupported']]];
        $this->rejects(fn () => app(GeneratedFactValidator::class)->validateAdvisory(json_encode($bad), $context));
    }

    public function test_stale_semantic_execution_and_unknown_claim_references_fail_closed(): void
    {
        $a = $this->article();
        $this->validation->record($a, $this->owner);
        $p = $this->provider();
        $run = app(AiEngine::class)->reserve($p, ['locale' => 'en', 'request_token' => (string) Str::uuid(), 'article_context' => $this->validation->context($a)], $this->owner, 'article_check');
        app(ArticleCmsService::class)->save($a, $this->input(['revision_id' => $a->current_revision_id, 'headline' => 'A different exact revision.']), $this->owner);
        app(AiEngine::class)->execute($run->id);
        $this->assertSame('failed', $run->refresh()->status);
        Http::assertNothingSent();
    }

    public function test_exact_duplicates_cannot_be_overridden_and_candidate_changes_invalidate_review(): void
    {
        $original = $this->article();
        $a = $this->article();
        $check = $this->validation->record($a, $this->owner);
        $this->assertSame('exact_duplicate', $check->report_json['duplicates'][0]['classification']);
        $check = $this->validation->assess($a, $check->lock_version, $this->assessments($check), [$original->id => ['decision' => 'distinct_or_follow_up', 'notes' => 'Cannot override exact content.']], 'Attempt exact duplicate.', $this->owner);
        $this->assertSame('unresolved', $check->status);
        $this->rejects(fn () => $this->validation->guard($a, app(ArticleCmsService::class)->workingCopy($a)));
        $candidates = app(DuplicateDetector::class)->inspect(app(ArticleCmsService::class)->workingCopy($original), $original->id);
        $this->assertSame([$a->id], array_unique(array_column($candidates, 'article_id')));
    }

    public function test_validation_endpoints_reject_forged_versions_missing_confirm_and_unauthorized_users(): void
    {
        $a = $this->article();
        $check = $this->validation->record($a, $this->owner);
        $this->postJson('/admin/news-posts/'.$a->id.'/validation/analyze', ['revision_id' => $a->current_revision_id])->assertUnprocessable();
        $this->postJson('/admin/news-posts/'.$a->id.'/validation/analyze', ['revision_id' => $a->current_revision_id + 1, 'confirm' => 'yes'])->assertConflict();
        $other = User::factory()->create();
        $role = Role::create(['key' => 'editorial-denied', 'name' => 'No verification permission']);
        $role->permissions()->attach(Permission::where('key', 'media.manage')->first());
        $other->roles()->attach($role);
        $this->flushSession();
        $this->actingAs($other)->withSession(['password_hash_web' => $other->getAuthPassword()]);
        $this->get('/admin/news-posts/'.$a->id.'/validation')->assertForbidden();
        $this->postJson('/admin/news-posts/'.$a->id.'/validation/assess', ['revision_id' => $a->current_revision_id, 'version' => $check->lock_version, 'confirm' => 'yes'])->assertForbidden();
    }

    public function test_controlled_evaluation_records_expected_observed_errors_and_unresolved_limits(): void
    {
        $data = json_decode(file_get_contents(base_path('tests/Fixtures/editorial-evaluation.json')), true, 512, JSON_THROW_ON_ERROR);
        $rows = [];
        foreach ($data['facts'] as $case) {
            $observed = app(GeneratedFactValidator::class)->compare($case['claim'], $case['evidence'])['decision'];
            $rows[] = ['type' => 'fact', 'id' => $case['id'], 'expected' => $case['expected'], 'observed' => $observed, 'limitation_case' => $case['limitation_case'] ?? false];
        }
        foreach ($data['duplicates'] as $case) {
            $observed = app(DuplicateDetector::class)->compare($case['a'], $case['b'])['classification'];
            $rows[] = ['type' => 'duplicate', 'id' => $case['id'], 'expected' => $case['expected'], 'observed' => $observed, 'limitation_case' => $case['limitation_case'] ?? false];
        }
        $mismatches = array_values(array_filter($rows, fn ($r) => $r['expected'] !== $r['observed']));
        $duplicate = ['exact_duplicate', 'near_duplicate', 'translation_candidate'];
        $report = [
            'classification' => $data['classification'],
            'cases' => $rows,
            'total' => count($rows),
            'classification_mismatches' => count($mismatches),
            'incorrect_acceptance' => count(array_filter($mismatches, fn ($r) => $r['type'] === 'fact' && $r['observed'] === 'supported_advisory')),
            'incorrect_rejection' => count(array_filter($mismatches, fn ($r) => $r['type'] === 'fact' && $r['expected'] === 'supported_advisory' && $r['observed'] === 'blocked')),
            'duplicate_false_positives' => count(array_filter($mismatches, fn ($r) => $r['type'] === 'duplicate' && in_array($r['observed'], $duplicate, true) && ! in_array($r['expected'], $duplicate, true))),
            'duplicate_false_negatives' => count(array_filter($mismatches, fn ($r) => $r['type'] === 'duplicate' && in_array($r['expected'], $duplicate, true) && ! in_array($r['observed'], $duplicate, true))),
            'unresolved' => count(array_filter($rows, fn ($r) => $r['observed'] === 'unresolved')),
            'publication_approvals' => 0,
        ];
        $directory = storage_path('app/phase12_2');
        if (! is_dir($directory)) {
            mkdir($directory, 0777, true);
        }
        file_put_contents($directory.'/evaluation.json', json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        foreach ($rows as $row) {
            if (! $row['limitation_case'] || in_array($row['id'], ['paraphrase-limitation', 'deep-paraphrase'], true)) {
                $this->assertSame($row['expected'], $row['observed'], $row['id']);
            }
        }
        $this->assertGreaterThan(0, $report['unresolved']);
        $this->assertGreaterThanOrEqual(26, $report['total']);
    }

    public function test_retention_policy_is_only_a_non_destructive_proposal(): void
    {
        $proposal = app(RetentionService::class)->proposedPolicy();
        $this->assertSame(168, $proposal['elapsed_hours']);
        $this->assertFalse($proposal['destructive_execution']);
        $this->assertSame('permanent_article_content_deletion', $proposal['deletion_behavior']);
        $this->assertSame(410, $proposal['public_removal_contract']['expired_url_status']);
        $this->assertStringContainsString('NOT APPROVED', $proposal['status']);
        $this->assertSame('EXCLUDED', $proposal['manual_news']);
        $this->assertSame('PRESERVE', $proposal['shared_media']);
        $this->assertSame('DISABLED', app(RetentionService::class)->preview('published_at')['destructive_execution']);
    }

    public function test_supported_certainty_paraphrase_still_requires_exact_evidence_and_human_assessment(): void
    {
        $this->evidence = 'The vaccine is effective according to the completed study.';
        $claim = 'The vaccine proves effective.';
        $article = $this->article(['headline' => $claim, 'summary' => $claim, 'body' => '<p>'.$claim.'</p>', 'seo_title' => $claim, 'seo_description' => $claim]);
        $check = $this->validation->record($article, $this->owner);
        $this->assertSame('needs_human_review', $check->report_json['status']);
        $this->assertSame(['supported_advisory'], array_values(array_unique(array_column($check->report_json['claims'], 'decision'))));
        $copy = app(ArticleCmsService::class)->workingCopy($article);
        $this->rejects(fn () => $this->validation->guard($article, $copy));
        $assessments = $this->assessments($check);
        $key = array_key_first($assessments);
        $assessments[$key]['quote'] = 'The vaccine is effective';
        $this->rejects(fn () => $this->validation->assess($article, $check->lock_version, $assessments, [], 'Shortened evidence.', $this->owner));
        $reviewed = $this->validation->assess($article, $check->lock_version, $this->assessments($check), [], 'Human checked the complete matching evidence.', $this->owner);
        $this->assertSame('reviewed', $reviewed->status);
        $this->assertSame(0, $article->publicationEvents()->count());
    }

    public function test_index_retrieves_old_deep_paraphrase_past_700_translations_and_replaces_stale_keys(): void
    {
        $old = app(ArticleCmsService::class)->save(null, $this->input([
            'headline' => 'Dhaka opens schools', 'slug' => 'old-indexed-school-event',
            'body' => '<p>Ten schools opened.</p>', 'event_date' => '2021-01-05',
        ]), $this->owner);
        $record = array_intersect_key($old->getRawOriginal(), array_flip(['author_id', 'category_id', 'content_type', 'status', 'verification_status']));
        DB::table('articles')->insert(array_fill(0, 725, $record));
        $ids = Article::where('id', '>', $old->id)->orderBy('id')->pluck('id')->all();
        $translations = array_map(fn ($id) => [
            'article_id' => $id, 'locale' => 'en', 'slug' => "later-indexed-$id",
            'headline' => "Distinct demonstrator $id", 'body' => '<p>Unrelated observation.</p>',
        ], $ids);
        foreach (array_chunk($translations, 100) as $batch) {
            DB::table('article_translations')->insert($batch);
        }
        $index = app(DuplicateCandidateIndex::class);
        $oldTranslation = $old->translations()->firstOrFail();
        Article::with('translations', 'sources')->where('id', '>', $old->id)->chunkById(100, function ($articles) use ($index): void {
            foreach ($articles as $article) {
                $index->refresh($article);
            }
        });
        $query = ['translations' => ['en' => ['headline' => 'Capital pupils receive classrooms', 'body' => '<p>Municipal learning facilities became operational.</p>']]];
        $this->assertSame(725, DB::table('article_translations')->where('id', '>', $oldTranslation->id)->count());
        DB::enableQueryLog();
        try {
            $start = hrtime(true);
            $matches = app(DuplicateDetector::class)->inspect($query);
            $elapsed = (hrtime(true) - $start) / 1e6;
            $queries = DB::getQueryLog();
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
        $this->assertSame([$old->id], array_column($matches, 'article_id'));
        $this->assertSame('near_duplicate', $matches[0]['classification']);
        $lookup = array_values(array_filter($queries, fn ($q) => str_contains($q['query'], 'article_duplicate_keys')));
        $this->assertNotEmpty($lookup);
        foreach ($lookup as $statement) {
            $this->assertStringContainsString('limit '.DuplicateCandidateIndex::HITS, $statement['query']);
        }
        $matchedTerm = collect($lookup)->first(fn ($q) => str_starts_with($q['bindings'][0], 'e'));
        $this->assertNotNull($matchedTerm);
        $plan = DB::select('EXPLAIN '.$matchedTerm['query'], $matchedTerm['bindings']);
        $termAccess = collect($plan)->firstWhere('table', 'candidate');
        $this->assertSame('PRIMARY', $termAccess->key);
        $this->assertContains($termAccess->type, ['ref', 'range']);
        $this->assertCount(0, app(DuplicateDetector::class)->inspect($query, $old->id));
        $this->assertContains($old->id, app(DuplicateDetector::class)->articles('DHAKA opens schools'));
        $directory = storage_path('app/phase12_2');
        if (! is_dir($directory)) {
            mkdir($directory, 0777, true);
        }
        file_put_contents($directory.'/older-corpus.json', json_encode([
            'translations' => count($ids) + 1, 'newer_translations' => count($ids),
            'matched_old' => 1, 'candidate_queries' => count($lookup), 'sql_queries' => count($queries),
            'elapsed_ms' => round($elapsed, 2), 'index_access' => $termAccess->type, 'index' => $termAccess->key,
        ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

        $updated = app(ArticleCmsService::class)->save($old, $this->input([
            'revision_id' => $old->current_revision_id, 'headline' => 'Khulna repairs a road',
            'slug' => 'old-indexed-school-event', 'body' => '<p>A road was repaired.</p>',
        ]), $this->owner);
        $this->assertSame([], app(DuplicateDetector::class)->articles('Dhaka opens schools'));
        $this->assertSame([], app(DuplicateDetector::class)->inspect($query));
        $this->assertSame([$updated->id], app(DuplicateDetector::class)->articles('Khulna repairs a road'));
    }

    public function test_reviewed_exact_revision_publishes_once_and_new_duplicate_candidates_block_prior_review(): void
    {
        $a = $this->article();
        $check = $this->validation->record($a, $this->owner);
        $this->validation->assess($a, $check->lock_version, $this->assessments($check), [], 'Human exact revision review.', $this->owner);
        foreach (['submit', 'verify', 'approve', 'publish'] as $action) {
            $a = app(ArticleCmsService::class)->action($a, $action, ['revision_id' => $a->current_revision_id, 'notes' => 'Synthetic human editorial findings.'], $this->owner);
        }
        $this->assertSame('published', $a->status->value);
        $this->assertSame(1, $a->publicationEvents()->count());
        $this->assertSame('reviewed', EditorialCheck::where('article_revision_id', $a->current_revision_id)->value('status'));
        $this->article();
        $this->rejects(fn () => $this->validation->guard($a, app(ArticleCmsService::class)->workingCopy($a)));
    }
}
