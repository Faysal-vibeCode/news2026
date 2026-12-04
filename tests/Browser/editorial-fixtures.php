<?php

use App\Models\AiProvider;
use App\Models\Article;
use App\Models\AuditLog;
use App\Models\EditorialCheck;
use App\Models\Role;
use App\Models\User;
use App\Services\Ai\ProviderConfiguration;
use App\Services\ArticleCmsService;
use App\Services\EditorialValidationService;
use App\Services\Research\ResearchService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

require dirname(__DIR__).'/bootstrap.php';
require __DIR__.'/research-http.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('testing') || DB::connection()->getDatabaseName() !== 'news_app_test') {
    throw new RuntimeException('Isolated QA only.');
}
registerResearchFixtures();
$out = storage_path('app/phase12_2');
$path = $out.'/browser-login.json';
$mode = $argv[1] ?? 'inspect';
if ($mode === 'setup') {
    if (is_file($path)) {
        throw new RuntimeException('Inspect existing editorial fixtures first.');
    }
    $state = json_decode(file_get_contents(storage_path('app/phase12/fixture-state.json')), true, 512, JSON_THROW_ON_ERROR);
    $owner = User::findOrFail($state['owner_id']);
    $password = bin2hex(random_bytes(20)).'Aa9!';
    $second = User::factory()->create(['name' => 'Synthetic Independent Risk Reviewer', 'email' => 'editorial-risk@example.test', 'password' => $password]);
    $second->roles()->attach(Role::where('key', 'owner')->first());
    $provider = AiProvider::findOrFail($state['provider_id'])->replicate();
    $provider->provider_key = 'anthropic';
    $provider->display_name = 'Synthetic independent reviewer';
    $settings = $provider->settings_json;
    $settings['endpoint'] = config('ai.providers.anthropic.endpoint');
    $provider->settings_json = $settings;
    $provider->save();
    $settings['connection'] = ['status' => 'TEST ONLY — VERIFIED', 'fingerprint' => app(ProviderConfiguration::class)->fingerprint($provider)];
    $provider->update(['settings_json' => $settings]);
    $research = app(ResearchService::class)->reserve(['topic' => 'Synthetic editorial validation event', 'locale' => 'en', 'source_ids' => $state['source_ids'], 'request_token' => (string) Str::uuid()], $owner);
    app(ResearchService::class)->execute($research->id);
    $research->refresh();
    app(ResearchService::class)->addClaim($research, ['version' => $research->lock_version, 'claim_text' => 'The fixture event occurred yesterday.', 'event_at' => now()->subDay()->toAtomString(), 'event_date_confirmed' => true, 'review_notes' => 'Synthetic human inspection.', 'links' => $research->evidence()->get()->map(fn ($e) => ['evidence_id' => $e->id, 'stance' => 'supports', 'quote' => 'The fixture event occurred yesterday.'])->all()], $owner);
    $sentence = 'The findings are preliminary.';
    $article = app(ArticleCmsService::class)->save(null, ['revision_id' => 0, 'locale' => 'en', 'author_id' => $owner->id, 'category_id' => $state['category_id'], 'content_type' => 'news', 'headline' => $sentence, 'slug' => 'synthetic-editorial-risk', 'summary' => $sentence, 'body' => '<p>'.$sentence.'</p>', 'seo_title' => $sentence, 'seo_description' => $sentence, 'featured_media_id' => $state['media_id'], 'is_featured' => false, 'is_story' => false, 'robots_index' => false, 'sources' => [['url' => 'https://first.example.test/editorial', 'publisher_name' => 'Synthetic evidence', 'source_type' => 'official', 'retrieved_at' => now()->subHour()->toAtomString(), 'evidence_excerpt' => $sentence, 'verification_notes' => 'Synthetic human evidence.']]], $owner);
    $article->update(['is_ai_assisted' => true]);
    app(EditorialValidationService::class)->record($article, $owner);
    $cms = app(ArticleCmsService::class);
    $copy = $cms->workingCopy($article);
    $base = $copy['article'] + ['revision_id' => 0, 'locale' => 'en', 'robots_index' => false];
    $old = $cms->save(null, array_replace($base, [
        'headline' => 'Dhaka opens schools', 'slug' => 'phase12-2-index-original',
        'body' => '<p>Ten schools opened.</p>', 'event_date' => '2021-01-05',
    ]), $owner);
    $paraphrase = $cms->save(null, array_replace($base, [
        'headline' => 'Capital pupils receive classrooms', 'slug' => 'phase12-2-index-paraphrase',
        'body' => '<p>Municipal learning facilities became operational.</p>', 'event_date' => '2021-01-05',
    ]), $owner);
    $proof = $cms->save(null, array_replace($base, [
        'headline' => 'The vaccine proves effective.', 'slug' => 'phase12-2-fact-context',
        'body' => '<p>The vaccine proves effective.</p>',
        'sources' => [array_replace($copy['sources'][0], ['evidence_excerpt' => 'The vaccine is effective according to the completed study.'])],
    ]), $owner);
    $proof->update(['is_ai_assisted' => true]);
    file_put_contents($path, json_encode([
        'article_id' => $article->id, 'research_id' => $research->id, 'evidence_id' => $research->evidence()->first()->id,
        'source_id' => $state['source_ids'][0], 'primary_id' => $state['provider_id'], 'secondary_id' => $provider->id,
        'second_user_id' => $second->id, 'second_email' => $second->email, 'second_password' => $password,
        'old_article_id' => $old->id, 'paraphrase_id' => $paraphrase->id, 'context_article_id' => $proof->id,
    ], JSON_THROW_ON_ERROR));
    echo 'Synthetic editorial fixtures ready; secrets not printed.';
} elseif ($mode === 'cleanup') {
    $state = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    if (Article::whereKey($state['article_id'])->exists()) {
        throw new RuntimeException('Run automation fixture cleanup before editorial identity cleanup.');
    }
    AiProvider::whereKey($state['secondary_id'])->delete();
    AuditLog::where('actor_id', $state['second_user_id'])->delete();
    DB::table('sessions')->where('user_id', $state['second_user_id'])->delete();
    User::whereKey($state['second_user_id'])->delete();
    unlink($path);
    echo 'Editorial fixture identities cleaned.';
} else {
    echo json_encode(['database' => DB::connection()->getDatabaseName(), 'editorial_checks' => EditorialCheck::count(), 'articles' => Article::count()]);
}
