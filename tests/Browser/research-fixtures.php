<?php

use App\Exceptions\AiOperationException;
use App\Models\AiProvider;
use App\Models\AiRun;
use App\Models\Article;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\ResearchRequest;
use App\Models\ResearchSource;
use App\Models\Role;
use App\Models\User;
use App\Services\Ai\ProviderConfiguration;
use App\Services\Research\ResearchService;
use Database\Seeders\FoundationReferenceSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

require dirname(__DIR__).'/bootstrap.php';
require __DIR__.'/research-http.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('testing') || DB::connection()->getDatabaseName() !== 'news_app_test') {
    throw new RuntimeException('Isolated QA required.');
}
$out = storage_path('app/phase11');
$mode = $argv[1] ?? 'inspect';
if ($mode === 'setup') {
    if (ResearchRequest::count() || ResearchSource::count() || AiProvider::count() || is_file($out.'/fixture-state.json')) {
        throw new RuntimeException('QA data must be empty before setup.');
    }
    $app->make(FoundationReferenceSeeder::class)->run();
    $password = bin2hex(random_bytes(20)).'Aa9!';
    $owner = User::factory()->create(['name' => 'Synthetic Research QA', 'email' => 'research-browser@example.test', 'password' => $password]);
    $owner->roles()->attach(Role::where('key', 'owner')->first());
    $category = Category::factory()->create(['default_name' => 'Synthetic research desk', 'slug' => 'synthetic-research-desk', 'is_active' => true]);
    registerResearchFixtures();
    $providers = [];
    foreach (['openai', 'anthropic'] as $key) {
        $p = AiProvider::create(['provider_key' => $key, 'display_name' => 'Synthetic research '.$key, 'model_identifier' => 'synthetic-research-model', 'encrypted_credentials' => ['api_key' => 'synthetic-research-key'], 'is_active' => true, 'daily_quota_limit' => 50, 'timeout_seconds' => 30, 'lock_version' => 1, 'settings_json' => ['endpoint' => config('ai.providers.'.$key.'.endpoint'), 'structured_output' => false, 'max_output_tokens' => 2000, 'daily_token_limit' => 1000000, 'max_concurrent' => 1]]);
        $settings = $p->settings_json;
        $settings['connection'] = ['status' => 'TEST ONLY — VERIFIED', 'fingerprint' => app(ProviderConfiguration::class)->fingerprint($p)];
        $p->update(['settings_json' => $settings]);
        $providers[$key] = $p->id;
    }
    file_put_contents($out.'/fixture-state.json', json_encode(['owner_id' => $owner->id, 'category_id' => $category->id, 'providers' => $providers], JSON_THROW_ON_ERROR));
    file_put_contents($out.'/browser-login.json', json_encode(['email' => $owner->email, 'password' => $password, 'category_id' => $category->id, 'providers' => $providers], JSON_THROW_ON_ERROR));
    echo 'Synthetic QA setup complete; no credentials printed.';
} elseif ($mode === 'reset-limits') {
    DB::table('cache')->delete();
    echo 'Isolated cache reset.';
} elseif ($mode === 'worker') {
    registerResearchFixtures();
    $payload = DB::table('jobs')->where('queue', 'research')->value('payload');
    if (! is_string($payload) || str_contains($payload, 'api_key') || str_contains($payload, 'feed_url')) {
        throw new RuntimeException('Unsafe or missing queue payload.');
    }
    Artisan::call('queue:work', ['connection' => 'research_database', '--queue' => 'research', '--once' => true, '--tries' => 1, '--timeout' => 150, '--sleep' => 0]);
    echo json_encode(['remaining_jobs' => DB::table('jobs')->where('queue', 'research')->count(), 'credential_free_payload' => true]);
} elseif ($mode === 'concurrency-state') {
    $state = json_decode(file_get_contents($out.'/fixture-state.json'), true, 24, JSON_THROW_ON_ERROR);
    ResearchSource::where('approved_by', $state['owner_id'])->update(['is_active' => true, 'quota_date' => now()->utc()->toDateString(), 'reserved_requests' => 0]);
    echo json_encode(['actor_id' => $state['owner_id'], 'source_ids' => ResearchSource::where('approved_by', $state['owner_id'])->orderBy('id')->pluck('id')->all()]);
} elseif ($mode === 'concurrency-worker') {
    registerResearchFixtures();
    config(['research.daily_requests' => 1]);
    while (microtime(true) < (float) $argv[4]) {
        usleep(10000);
    }
    try {
        $run = app(ResearchService::class)->reserve(['request_token' => (string) Str::uuid(), 'topic' => 'Synthetic concurrent request', 'locale' => 'en', 'source_ids' => [(int) $argv[3]]], User::findOrFail((int) $argv[2]));
        echo json_encode(['result' => 'RESERVED', 'id' => $run->id]);
    } catch (AiOperationException $e) {
        echo json_encode(['result' => $e->category]);
    }
} elseif ($mode === 'cleanup') {
    $state = json_decode(file_get_contents($out.'/fixture-state.json'), true, 24, JSON_THROW_ON_ERROR);
    DB::transaction(function () use ($state): void {
        AiRun::where('actor_id', $state['owner_id'])->delete();
        foreach (Article::where('author_id', $state['owner_id'])->get() as $a) {
            $a->update(['current_revision_id' => null]);
            $a->sources()->delete();
            $a->translations()->delete();
            $a->revisions()->delete();
            $a->delete();
        }
        $ids = ResearchRequest::where('actor_id', $state['owner_id'])->pluck('id');
        DB::table('research_claims')->whereIn('research_request_id', $ids)->delete();
        DB::table('research_evidence')->whereIn('research_request_id', $ids)->delete();
        ResearchRequest::whereIn('id', $ids)->delete();
        ResearchSource::where('approved_by', $state['owner_id'])->delete();
        AiProvider::whereIn('id', $state['providers'])->delete();
        AuditLog::where('actor_id', $state['owner_id'])->delete();
        DB::table('sessions')->where('user_id', $state['owner_id'])->delete();
        Category::whereKey($state['category_id'])->delete();
        User::whereKey($state['owner_id'])->delete();
        DB::table('cache')->delete();
    });
    unlink($out.'/fixture-state.json');
    unlink($out.'/browser-login.json');
    $counts = ['research_sources' => ResearchSource::count(), 'research_requests' => ResearchRequest::count(), 'ai_runs' => AiRun::count(), 'qa_users' => User::where('email', 'research-browser@example.test')->count()];
    file_put_contents($out.'/cleanup.json', json_encode($counts, JSON_THROW_ON_ERROR));
    echo json_encode($counts);
} else {
    echo json_encode(['requests' => ResearchRequest::get(['id', 'topic', 'status', 'decision'])->toArray(), 'evidence_count' => DB::table('research_evidence')->count(), 'claims_count' => DB::table('research_claims')->count(), 'ai_statuses' => AiRun::pluck('status')->all(), 'articles' => Article::get(['id', 'status', 'verification_status'])->toArray()], JSON_THROW_ON_ERROR);
}
