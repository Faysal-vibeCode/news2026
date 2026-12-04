<?php

use App\Exceptions\AiOperationException;
use App\Jobs\GenerateAiRun;
use App\Models\AiProvider;
use App\Models\AiRun;
use App\Models\Article;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Services\Ai\AiEngine;
use Database\Seeders\FoundationReferenceSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

require dirname(__DIR__).'/bootstrap.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('testing') || DB::connection()->getDatabaseName() !== 'news_app_test') {
    throw new RuntimeException('Test isolation required.');
}
$out = storage_path('app/phase10');
$statePath = $out.'/fixture-state.json';
$mode = $argv[1] ?? 'inspect';
config(['ai.allow_test_transport' => true]);
if ($mode === 'setup') {
    if (is_file($statePath)) {
        throw new RuntimeException('Clean existing fixtures first.');
    }
    $app->make(FoundationReferenceSeeder::class)->run();
    if (AiProvider::count()) {
        throw new RuntimeException('QA database already contains provider data; inspect before setup.');
    }
    $password = bin2hex(random_bytes(20)).'Aa9!';
    $owner = User::factory()->create(['name' => 'Synthetic AI QA Reviewer', 'email' => 'ai-browser@example.test', 'password' => $password]);
    $owner->roles()->attach(Role::where('key', 'owner')->first());
    $category = Category::factory()->create(['default_name' => 'Synthetic AI Desk', 'slug' => 'synthetic-ai-desk', 'is_active' => true]);
    file_put_contents($statePath, json_encode(['owner_id' => $owner->id, 'category_id' => $category->id], JSON_THROW_ON_ERROR));
    file_put_contents($out.'/browser-login.json', json_encode(['email' => $owner->email, 'password' => $password, 'category_id' => $category->id], JSON_THROW_ON_ERROR));
    echo json_encode(['database' => 'news_app_test', 'owner_id' => $owner->id, 'category_id' => $category->id]);
} elseif ($mode === 'clear-rate-limit') {
    DB::table('cache')->delete();
    echo 'Isolated QA cache reset.';
} elseif ($mode === 'queue-check') {
    $state = json_decode(file_get_contents($statePath), true);
    $provider = AiProvider::where('provider_key', 'gemini')->firstOrFail();
    Http::preventStrayRequests();
    Http::fake(['*' => Http::response(['modelVersion' => 'synthetic-model-v1', 'candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => '{"ok":true}']]]]]], 200, ['Content-Type' => 'application/json'])]);
    config(['ai.queue_connection' => 'ai_database']);
    $run = app(AiEngine::class)->reserve($provider, ['request_token' => (string) Str::uuid()], User::findOrFail($state['owner_id']), 'connection');
    GenerateAiRun::dispatch($run->id);
    $payload = DB::table('jobs')->where('queue', 'ai')->value('payload');
    if (! is_string($payload) || str_contains($payload, 'synthetic-browser-key') || str_contains($payload, 'api_key')) {
        throw new RuntimeException('Queue payload safety failed.');
    }
    Artisan::call('queue:work', ['connection' => 'ai_database', '--queue' => 'ai', '--once' => true, '--tries' => 1, '--timeout' => 110, '--sleep' => 0]);
    $evidence = ['database' => 'news_app_test', 'transport' => 'HTTP fake; no live API', 'run_status' => $run->refresh()->status, 'remaining_ai_jobs' => DB::table('jobs')->where('queue', 'ai')->count(), 'payload_contains_credentials' => false];
    file_put_contents($out.'/queue.json', json_encode($evidence, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
    if ($run->status !== 'completed' || $evidence['remaining_ai_jobs'] !== 0) {
        throw new RuntimeException('Isolated queue operation failed.');
    }
    echo json_encode($evidence);
} elseif ($mode === 'concurrency-state') {
    $state = json_decode(file_get_contents($statePath), true);
    $p = AiProvider::where('provider_key', 'anthropic')->firstOrFail();
    $p->update(['daily_quota_limit' => AiRun::where('ai_provider_id', $p->id)->where('created_at', '>=', now()->utc()->startOfDay())->count() + 1]);
    echo json_encode(['provider_id' => $p->id, 'owner_id' => $state['owner_id']]);
} elseif ($mode === 'concurrency-worker') {
    while (microtime(true) < (float) $argv[4]) {
        usleep(20000);
    }
    try {
        $run = app(AiEngine::class)->reserve(AiProvider::findOrFail((int) $argv[2]), ['request_token' => (string) Str::uuid()], User::findOrFail((int) $argv[3]), 'connection');
        echo json_encode(['result' => 'RESERVED', 'run_id' => $run->id]);
    } catch (AiOperationException $e) {
        echo json_encode(['result' => $e->category]);
    }
} elseif ($mode === 'cleanup') {
    $state = json_decode(file_get_contents($statePath), true);
    DB::transaction(function () use ($state): void {
        AiRun::where('actor_id', $state['owner_id'])->delete();
        foreach (Article::where('author_id', $state['owner_id'])->get() as $article) {
            $article->update(['current_revision_id' => null]);
            $article->sources()->delete();
            $article->translations()->delete();
            $article->revisions()->delete();
            $article->delete();
        }
        AiProvider::where('display_name', 'like', 'Synthetic browser %')->delete();
        Setting::where('updated_by', $state['owner_id'])->delete();
        AuditLog::where('actor_id', $state['owner_id'])->delete();
        DB::table('sessions')->where('user_id', $state['owner_id'])->delete();
        Category::whereKey($state['category_id'])->delete();
        User::whereKey($state['owner_id'])->delete();
        DB::table('cache')->delete();
    });
    unlink($out.'/browser-login.json');
    unlink($statePath);
    echo json_encode(['fixture_users' => User::whereKey($state['owner_id'])->count(), 'ai_providers' => AiProvider::count(), 'ai_runs' => AiRun::where('actor_id', $state['owner_id'])->count(), 'fixture_articles' => Article::where('author_id', $state['owner_id'])->count()]);
} else {
    echo json_encode(['database' => DB::connection()->getDatabaseName(), 'providers' => AiProvider::all()->map(fn ($p) => ['id' => $p->id, 'key' => $p->provider_key, 'status' => $p->settings_json['connection']['status'] ?? 'NOT TESTED', 'credential_encrypted' => ! str_contains($p->getRawOriginal('encrypted_credentials') ?? '', 'synthetic-browser-key')]), 'runs' => AiRun::all()->map(fn ($r) => ['id' => $r->id, 'task' => $r->task, 'status' => $r->status, 'model' => $r->model_identifier, 'usage' => $r->usage_json, 'article_id' => $r->article_id, 'error' => $r->error_category, 'input_encrypted' => ! str_contains($r->getRawOriginal('request_payload') ?? '', 'Synthetic browser topic')])], JSON_THROW_ON_ERROR);
}
