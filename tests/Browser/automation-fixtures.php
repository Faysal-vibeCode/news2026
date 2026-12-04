<?php

use App\Exceptions\AiOperationException;
use App\Jobs\AdvanceAutomationRun;
use App\Models\AiProvider;
use App\Models\AiRun;
use App\Models\Article;
use App\Models\AuditLog;
use App\Models\AutomationRun;
use App\Models\Category;
use App\Models\EditorialCheck;
use App\Models\Media;
use App\Models\ResearchRequest;
use App\Models\ResearchSource;
use App\Models\RetentionCase;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Services\Ai\ProviderConfiguration;
use App\Services\ArticleCmsService;
use App\Services\Automation\AutomationConfiguration;
use App\Services\Automation\AutomationService;
use App\Services\Research\ResearchService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Database\Seeders\FoundationReferenceSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Support\EditorialFixtures;

require dirname(__DIR__).'/bootstrap.php';
require __DIR__.'/research-http.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('testing') || DB::connection()->getDatabaseName() !== 'news_app_test') {
    throw new RuntimeException('Isolated QA only.');
}
registerResearchFixtures();
$out = storage_path('app/phase12');
$statePath = $out.'/fixture-state.json';
$mode = $argv[1] ?? 'inspect';
if ($mode === 'setup') {
    if (AutomationRun::count() || ResearchRequest::count() || AiProvider::count() || is_file($statePath)) {
        throw new RuntimeException('Existing QA data requires inspection/cleanup first.');
    }
    $app->make(FoundationReferenceSeeder::class)->run();
    $password = bin2hex(random_bytes(20)).'Aa9!';
    $owner = User::factory()->create(['name' => 'Synthetic Automation QA', 'email' => 'automation-browser@example.test', 'password' => $password]);
    $owner->roles()->attach(Role::where('key', 'owner')->first());
    $category = Category::factory()->create(['default_name' => 'Synthetic automation desk', 'slug' => 'synthetic-automation-desk', 'is_active' => true]);
    $sources = [];
    foreach (['first.example.test', 'second.example.test'] as $host) {
        $source = app(ResearchService::class)->saveSource(null, ['name' => 'Synthetic '.$host, 'feed_url' => 'https://'.$host.'/feed', 'source_type' => $host === 'first.example.test' ? 'official' : 'secondary', 'ownership_group' => $host, 'rights_notes' => 'Synthetic QA fixture; not a real publisher approval.', 'is_active' => true] + EditorialFixtures::credibility(), $owner);
        $sources[] = $source->id;
    }
    $provider = AiProvider::create(['provider_key' => 'openai', 'display_name' => 'Synthetic automation OpenAI', 'model_identifier' => 'synthetic-research-model', 'encrypted_credentials' => ['api_key' => 'synthetic-phase12-key'], 'is_active' => true, 'daily_quota_limit' => 50, 'timeout_seconds' => 30, 'lock_version' => 1, 'settings_json' => ['endpoint' => config('ai.providers.openai.endpoint'), 'structured_output' => false, 'max_output_tokens' => 2000, 'daily_token_limit' => 1000000, 'max_concurrent' => 1]]);
    $settings = $provider->settings_json;
    $settings['connection'] = ['status' => 'TEST ONLY — VERIFIED', 'fingerprint' => app(ProviderConfiguration::class)->fingerprint($provider)];
    $provider->update(['settings_json' => $settings]);
    $pixel = 'qa/phase12-'.bin2hex(random_bytes(6)).'.png';
    Storage::disk('public')->put($pixel, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lZsAAAAASUVORK5CYII='));
    $media = Media::factory()->create(['disk' => 'public', 'storage_key' => $pixel, 'visibility' => 'public', 'rights_status' => 'cleared', 'alt_text' => 'Synthetic test pixel', 'mime_type' => 'image/png', 'uploaded_by' => $owner->id]);
    Carbon::setTestNow(Carbon::now()->subMinutes(5));
    $article = app(ArticleCmsService::class)->save(null, ['revision_id' => 0, 'locale' => 'en', 'headline' => '[SYNTHETIC AUTOMATION] Approved fixture', 'slug' => 'synthetic-phase12-approved', 'summary' => 'Synthetic QA only.', 'body' => '<p>This is a synthetic editorial test fixture, not reporting.</p>', 'author_id' => $owner->id, 'category_id' => $category->id, 'content_type' => 'news', 'featured_media_id' => $media->id, 'is_featured' => false, 'is_story' => false, 'robots_index' => false, 'sources' => [['url' => 'https://evidence.example.test/fixture', 'publisher_name' => 'Synthetic evidence', 'source_type' => 'official', 'retrieved_at' => now()->subMinute()->toDateTimeString(), 'evidence_excerpt' => 'Synthetic evidence only.', 'verification_notes' => 'Synthetic manual findings.']]], $owner);
    foreach (['submit', 'verify', 'approve', 'schedule'] as $action) {
        $article = app(ArticleCmsService::class)->action($article, $action, ['revision_id' => $article->current_revision_id, 'notes' => 'Synthetic isolated human editorial fixture.', 'scheduled_at' => now()->addMinute()->toAtomString()], $owner);
    }
    Carbon::setTestNow();
    $state = ['owner_id' => $owner->id, 'category_id' => $category->id, 'provider_id' => $provider->id, 'source_ids' => $sources, 'media_id' => $media->id, 'pixel' => $pixel, 'scheduled_article_id' => $article->id];
    file_put_contents($statePath, json_encode($state, JSON_THROW_ON_ERROR));
    file_put_contents($out.'/browser-login.json', json_encode($state + ['email' => $owner->email, 'password' => $password], JSON_THROW_ON_ERROR));
    echo 'Isolated synthetic automation fixtures ready; no credentials printed.';
} elseif ($mode === 'reset-limits') {
    DB::table('cache')->delete();
    echo 'Isolated QA cache reset.';
} elseif ($mode === 'age-generated') {
    $state = json_decode(file_get_contents($statePath), true);
    $article = Article::where('author_id', $state['owner_id'])->where('is_ai_assisted', true)->firstOrFail();
    $copy = app(ArticleCmsService::class)->workingCopy($article);
    $translation = $copy['translations']['en'];
    $data = $translation + $copy['article'] + ['revision_id' => $article->current_revision_id, 'locale' => 'en', 'content_type' => 'news', 'sources' => $copy['sources']];
    $data['featured_media_id'] = $state['media_id'];
    $article = app(ArticleCmsService::class)->save($article, $data, User::findOrFail($state['owner_id']));
    $article->forceFill(['created_at' => now()->subDays(8)])->save();
    echo json_encode(['article_id' => $article->id, 'revision_id' => $article->current_revision_id, 'synthetic_age' => true]);
} elseif ($mode === 'scheduler-queue') {
    $state = json_decode(file_get_contents($statePath), true);
    $configuration = app(AutomationConfiguration::class);
    $settings = $configuration->current();
    $settings['enabled'] = true;
    $settings['mode'] = 'draft_only';
    $settings['daily_time'] = '00:00';
    $settings['timezone'] = 'UTC';
    $settings['daily_limit'] = 10;
    $settings['max_concurrent'] = 2;
    $settings['category_ids'] = [$state['category_id']];
    $settings['locales'] = ['en'];
    $settings['source_ids'] = $state['source_ids'];
    $settings['provider_id'] = $state['provider_id'];
    $settings['review_policy'] = 'human_only';
    $settings['secondary_provider_id'] = null;
    $configuration->save($settings, User::findOrFail($state['owner_id']));
    foreach (['APP_ENV' => 'testing', 'APP_DEBUG' => 'false', 'CACHE_STORE' => 'database', 'AUTOMATION_QUEUE_CONNECTION' => 'automation_database', 'RESEARCH_QUEUE_CONNECTION' => 'research_database', 'AI_QUEUE_CONNECTION' => 'ai_database', 'DB_CONNECTION' => 'mysql', 'DB_HOST' => config('database.connections.mysql.host'), 'DB_PORT' => (string) config('database.connections.mysql.port'), 'DB_DATABASE' => 'news_app_test', 'DB_USERNAME' => config('database.connections.mysql.username'), 'DB_PASSWORD' => config('database.connections.mysql.password')] as $key => $value) {
        $_ENV[$key] = $_SERVER[$key] = $value;
        putenv($key.'='.$value);
    }
    config(['cache.default' => 'database', 'automation.queue_connection' => 'automation_database', 'research.queue_connection' => 'research_database']);
    DB::table('cache')->delete();
    $before = AutomationRun::count();
    foreach (app(Schedule::class)->events() as $event) {
        if (str_contains($event->command ?? '', 'news:automation-tick')) {
            $event->sendOutputTo($out.'/scheduler-command-output.txt');
        }
    }
    $code = Artisan::call('schedule:run');
    file_put_contents($out.'/scheduler-output.txt', Artisan::output());
    if ($code !== 0) {
        throw new RuntimeException('Scheduler invocation failed.');
    }
    $run = AutomationRun::where('state', 'queued')->latest('id')->firstOrFail();
    AdvanceAutomationRun::dispatch($run->id);
    $payloads = DB::table('jobs')->where('queue', 'automation')->pluck('payload');
    if ($payloads->count() !== 1 || str_contains($payloads[0], 'api_key') || str_contains($payloads[0], 'source_ids')) {
        throw new RuntimeException('Unique/ID-only queue contract failed.');
    }
    Artisan::call('queue:work', ['connection' => 'automation_database', '--queue' => 'automation', '--once' => true, '--tries' => 1, '--timeout' => 300, '--sleep' => 0]);
    Artisan::call('queue:work', ['connection' => 'research_database', '--queue' => 'research', '--once' => true, '--tries' => 1, '--timeout' => 150, '--sleep' => 0]);
    AdvanceAutomationRun::dispatch($run->id);
    Artisan::call('queue:work', ['connection' => 'automation_database', '--queue' => 'automation', '--once' => true, '--tries' => 1, '--timeout' => 300, '--sleep' => 0]);
    $evidence = ['classification' => 'ISOLATED REAL SCHEDULER / DATABASE WORKERS; HTTP FAKES ONLY', 'scheduler_exit' => $code, 'new_runs' => AutomationRun::count() - $before, 'duplicate_queue_jobs_prevented' => true, 'credential_free_payload' => true, 'state' => $run->refresh()->state, 'research_status' => ResearchRequest::find($run->research_request_id)->status, 'remaining_jobs' => DB::table('jobs')->whereIn('queue', ['automation', 'research'])->count()];
    if ($evidence['state'] !== 'waiting_review' || $evidence['remaining_jobs'] !== 0) {
        throw new RuntimeException('Queue workflow did not pause for human review.');
    }
    file_put_contents($out.'/scheduler-queue.json', json_encode($evidence, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
    echo json_encode($evidence);
} elseif ($mode === 'publication-concurrency-state') {
    $state = json_decode(file_get_contents($statePath), true);
    $owner = User::findOrFail($state['owner_id']);
    $configuration = app(AutomationConfiguration::class);
    $settings = $configuration->current();
    $settings['mode'] = 'approved_revisions';
    $configuration->save($settings, $owner);
    foreach (AutomationRun::whereNotIn('state', AutomationService::TERMINAL)->get() as $pending) {
        app(AutomationService::class)->control($pending, 'cancel', $pending->lock_version, $owner);
    }
    $article = Article::findOrFail($state['scheduled_article_id']);
    $copy = app(ArticleCmsService::class)->workingCopy($article);
    $data = $copy['translations']['en'] + $copy['article'] + ['revision_id' => $article->current_revision_id, 'locale' => 'en', 'content_type' => 'news', 'sources' => $copy['sources'], 'is_significant_correction' => true, 'correction_reason' => 'Synthetic concurrent correction test.'];
    $article = app(ArticleCmsService::class)->save($article, $data, $owner);
    foreach (['submit', 'verify', 'approve', 'schedule'] as $action) {
        $article = app(ArticleCmsService::class)->action($article, $action, ['revision_id' => $article->current_revision_id, 'notes' => 'Synthetic isolated editorial correction.', 'scheduled_at' => now()->addMinute()->toAtomString()], $owner);
    }
    $executeAt = now()->addMinutes(2)->toAtomString();
    Carbon::setTestNow($executeAt);
    CarbonImmutable::setTestNow($executeAt);
    $run = app(AutomationService::class)->reservePublication($article, $owner);
    echo json_encode(['run_id' => $run->id, 'article_id' => $article->id, 'execute_at' => $executeAt, 'revision_count_before' => $article->revisions()->count(), 'publication_events_before' => $article->publicationEvents()->count()]);
} elseif ($mode === 'publication-concurrency-worker') {
    config(['automation.allow_test_publication' => true]);
    Carbon::setTestNow($argv[3]);
    CarbonImmutable::setTestNow($argv[3]);
    while (microtime(true) < (float) $argv[4]) {
        usleep(10000);
    }
    (new AdvanceAutomationRun((int) $argv[2]))->handle(app(AutomationService::class));
    $run = AutomationRun::findOrFail((int) $argv[2]);
    $article = Article::findOrFail($run->article_id);
    echo json_encode(['state' => $run->state, 'current_revision_id' => $article->current_revision_id, 'revision_count' => $article->revisions()->count(), 'publication_events' => $article->publicationEvents()->count(), 'publish_transitions' => count(array_filter($run->history_json, fn ($entry) => $entry['state'] === 'published'))]);
} elseif ($mode === 'concurrency-state') {
    $state = json_decode(file_get_contents($statePath), true);
    $configuration = app(AutomationConfiguration::class);
    $settings = $configuration->current();
    $settings['enabled'] = true;
    $settings['mode'] = 'draft_only';
    $settings['max_concurrent'] = 1;
    $settings['daily_limit'] = 10;
    $configuration->save($settings, User::findOrFail($state['owner_id']));
    foreach (AutomationRun::whereNotIn('state', AutomationService::TERMINAL)->get() as $run) {
        app(AutomationService::class)->control($run, 'cancel', $run->lock_version, User::findOrFail($state['owner_id']));
    }
    echo json_encode(['actor_id' => $state['owner_id'], 'category_id' => $state['category_id']]);
} elseif ($mode === 'concurrency-worker') {
    while (microtime(true) < (float) $argv[4]) {
        usleep(10000);
    }
    try {
        $run = app(AutomationService::class)->startDraft(User::findOrFail((int) $argv[2]), (string) Str::uuid(), (int) $argv[3], 'en');
        echo json_encode(['result' => 'RESERVED', 'id' => $run->id]);
    } catch (AiOperationException $e) {
        echo json_encode(['result' => $e->category]);
    }
} elseif ($mode === 'cleanup') {
    $state = json_decode(file_get_contents($statePath), true, 32, JSON_THROW_ON_ERROR);
    DB::transaction(function () use ($state): void {
        RetentionCase::where('classified_by', $state['owner_id'])->delete();
        AutomationRun::where('actor_id', $state['owner_id'])->delete();
        AiRun::where('actor_id', $state['owner_id'])->delete();
        foreach (Article::where('author_id', $state['owner_id'])->get() as $article) {
            EditorialCheck::where('article_id', $article->id)->delete();
            $article->publicationEvents()->delete();
            $article->update(['current_revision_id' => null]);
            $article->sources()->delete();
            $article->translations()->delete();
            $article->revisions()->delete();
            $article->delete();
        }
        $ids = ResearchRequest::where('actor_id', $state['owner_id'])->pluck('id');
        DB::table('research_claims')->whereIn('research_request_id', $ids)->delete();
        DB::table('research_evidence')->whereIn('research_request_id', $ids)->delete();
        ResearchRequest::whereIn('id', $ids)->delete();
        ResearchSource::where('approved_by', $state['owner_id'])->delete();
        AiProvider::whereKey($state['provider_id'])->delete();
        Setting::where('updated_by', $state['owner_id'])->delete();
        AuditLog::where('actor_id', $state['owner_id'])->delete();
        DB::table('sessions')->where('user_id', $state['owner_id'])->delete();
        DB::table('jobs')->whereIn('queue', ['automation', 'research', 'ai'])->delete();
        Media::whereKey($state['media_id'])->delete();
        Category::whereKey($state['category_id'])->delete();
        User::whereKey($state['owner_id'])->delete();
        DB::table('cache')->delete();
    });
    Storage::disk('public')->delete($state['pixel']);
    unlink($statePath);
    unlink($out.'/browser-login.json');
    $result = ['automation_runs' => AutomationRun::count(), 'retention_cases' => RetentionCase::count(), 'research_requests' => ResearchRequest::count(), 'ai_runs' => AiRun::count(), 'qa_users' => User::where('email', 'automation-browser@example.test')->count()];
    file_put_contents($out.'/cleanup.json', json_encode($result, JSON_THROW_ON_ERROR));
    echo json_encode($result);
} else {
    echo json_encode(['runs' => AutomationRun::get(['id', 'mode', 'state', 'article_id'])->toArray(), 'publication_events' => DB::table('publication_events')->count(), 'retention_cases' => RetentionCase::get(['id', 'state'])->toArray(), 'articles' => Article::get(['id', 'status', 'verification_status'])->toArray()], JSON_THROW_ON_ERROR);
}
