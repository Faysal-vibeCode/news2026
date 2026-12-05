<?php

use App\Models\AiProvider;
use App\Models\AiRun;
use App\Models\Article;
use App\Models\Category;
use App\Models\Locale;
use App\Models\Media;
use App\Models\NavigationItem;
use App\Models\Role;
use App\Models\SocialAccount;
use App\Models\User;
use App\Services\ArticleCmsService;
use App\Services\Automation\AutomationConfiguration;
use App\Services\Research\ResearchService;
use App\Services\Social\SocialConfiguration;
use Database\Seeders\FoundationReferenceSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Support\EditorialFixtures;

require dirname(__DIR__).'/bootstrap.php';

$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('testing') || DB::connection()->getDatabaseName() !== 'news_app_test') {
    throw new RuntimeException('Isolated test database required.');
}
$path = storage_path('app/phase22-2/workspace-browser');
if (! is_dir($path)) {
    mkdir($path, 0700, true);
}
$mode = $argv[1] ?? '';
$loginPath = $path.'/login.json';

if ($mode === 'reset') {
    $owner = User::where('email', 'workspace-browser@example.test')->first();
    $fixtureUsers = array_filter([$owner?->id, Media::where('storage_key', 'workspace-browser-pixel.png')->value('uploaded_by')]);
    if (! is_file($loginPath) || ! $owner || User::whereNotIn('id', $fixtureUsers)->exists()
        || AiProvider::where('display_name', '!=', 'Workspace fixture AI')->exists()
        || Article::where('author_id', '!=', $owner->id)->exists()) {
        throw new RuntimeException('Refusing to reset a database with non-workspace user records.');
    }
    Artisan::call('migrate:fresh', ['--force' => true]);
    foreach ([$loginPath, $path.'/clock.json', $path.'/queue.flag'] as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }
    echo 'Reset synthetic workspace test database.';
} elseif ($mode === 'setup') {
    if (User::query()->exists() || AiProvider::query()->exists() || Article::query()->exists() || SocialAccount::query()->exists()) {
        throw new RuntimeException('Browser fixture requires an empty isolated user, provider, article and social inventory.');
    }
    $app->make(FoundationReferenceSeeder::class)->run();
    Locale::where('code', 'bn')->update(['is_active' => true]);
    $password = bin2hex(random_bytes(20)).'Aa9!';
    $owner = User::factory()->create(['name' => 'Fixture Workspace Editor', 'email' => 'workspace-browser@example.test', 'password' => $password]);
    $owner->roles()->attach(Role::where('key', 'owner')->firstOrFail());
    $category = Category::factory()->create(['default_name' => 'Workspace Fixture Desk', 'slug' => 'workspace-fixture-desk', 'is_active' => true]);
    Storage::disk('public')->put('workspace-browser-pixel.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lZsAAAAASUVORK5CYII='));
    $media = Media::factory()->create(['disk' => 'public', 'uploaded_by' => $owner->id, 'storage_key' => 'workspace-browser-pixel.png', 'visibility' => 'public', 'rights_status' => 'cleared', 'alt_text' => 'Synthetic editorial test pixel', 'mime_type' => 'image/png']);
    SocialAccount::factory()->create(['platform' => 'x', 'account_name' => 'Fixture social account', 'remote_account_key' => 'fixture-social', 'permission_state' => 'verified', 'authorization_version' => 1, 'authorized_by' => $owner->id, 'encrypted_credentials' => ['access_token' => 'synthetic-browser-token']]);
    app(SocialConfiguration::class)->save(['version' => 0, 'enabled' => true, 'platforms' => ['x'], 'categories' => [$category->id], 'locales' => ['en'], 'delay_minutes' => 0, 'daily_limit' => 3, 'account_daily_limit' => 1, 'max_concurrent' => 1, 'timezone' => 'UTC', 'window_start' => null, 'window_end' => null], $owner);
    $source = app(ResearchService::class)->saveSource(null, [
        'name' => 'Workspace fixture publisher', 'ownership_group' => 'workspace-fixture', 'feed_url' => 'https://publisher.workspace.example.test/rss.xml',
        'source_type' => 'official', 'is_active' => true, 'rights_notes' => 'Fixture only.',
    ] + EditorialFixtures::credibility(), $owner);
    $independentSource = app(ResearchService::class)->saveSource(null, [
        'name' => 'Workspace fixture local newsroom', 'ownership_group' => 'workspace-fixture-newsroom', 'feed_url' => 'https://newsroom.workspace.example.test/rss.xml',
        'source_type' => 'secondary', 'is_active' => true, 'rights_notes' => 'Fixture only.',
    ] + EditorialFixtures::credibility(), $owner);
    file_put_contents($loginPath, json_encode(['email' => $owner->email, 'password' => $password, 'category_id' => $category->id, 'media_id' => $media->id, 'source_id' => $source->id, 'independent_source_id' => $independentSource->id], JSON_THROW_ON_ERROR));
    echo 'Isolated workspace browser fixtures prepared.';
} elseif ($mode === 'queue-on') {
    file_put_contents($path.'/queue.flag', 'ai_database');
} elseif ($mode === 'rate-reset') {
    DB::table('cache')->delete();
} elseif ($mode === 'schedule') {
    $article = Article::findOrFail((int) $argv[2]);
    $copy = app(ArticleCmsService::class)->workingCopy($article);
    if ($article->author->email !== 'workspace-browser@example.test' || $copy['status'] !== 'scheduled') {
        throw new RuntimeException('Expected isolated scheduled fixture.');
    }
    $owner = $article->author;
    $automation = app(AutomationConfiguration::class);
    $settings = $automation->current();
    $automation->save(array_replace($settings, ['enabled' => true, 'mode' => 'approved_revisions', 'category_ids' => [$article->category_id], 'locales' => ['en']]), $owner);
    config(['automation.allow_test_publication' => true]);
    Carbon::setTestNow(Carbon::parse($copy['scheduled_at'])->addMinute());
    Artisan::call('news:automation-tick');
    Artisan::call('news:automation-tick');
    file_put_contents($path.'/clock.json', json_encode(now()->toAtomString(), JSON_THROW_ON_ERROR));
    echo json_encode(['scheduled_at' => $copy['scheduled_at'], 'status' => $article->refresh()->status->value, 'events' => $article->publicationEvents()->count()], JSON_THROW_ON_ERROR);
} elseif ($mode === 'integrity') {
    echo json_encode([
        'database' => DB::connection()->getDatabaseName(),
        'migration_count' => DB::table('migrations')->count(),
        'physical_tables' => DB::table('information_schema.TABLES')->where('TABLE_SCHEMA', 'news_app_test')->where('TABLE_TYPE', 'BASE TABLE')->count(),
        'foreign_keys' => DB::table('information_schema.TABLE_CONSTRAINTS')->where('CONSTRAINT_SCHEMA', 'news_app_test')->where('CONSTRAINT_TYPE', 'FOREIGN KEY')->count(),
        'revision_fk_orphans' => Article::whereNotNull('current_revision_id')->whereDoesntHave('currentRevision')->count(),
        'profile_count' => NavigationItem::where('menu_group', 'social')->where('url', 'like', '%WorkspaceFixture%')->count(),
        'fixture_runs' => AiRun::orderBy('id')->get(['task', 'status', 'error_category'])->toArray(),
    ], JSON_THROW_ON_ERROR);
}
