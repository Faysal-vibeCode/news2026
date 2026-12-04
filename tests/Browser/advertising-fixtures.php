<?php

use App\Models\AdConfiguration;
use App\Models\AdPlacement;
use App\Models\Article;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\CategoryTranslation;
use App\Models\Media;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Services\Advertising\AdRegistry;
use App\Services\Advertising\AdSettings;
use Database\Seeders\FoundationReferenceSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

require dirname(__DIR__).'/bootstrap.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('testing') || DB::connection()->getDatabaseName() !== 'news_app_test'
    || DB::connection()->getDriverName() !== 'mysql') {
    throw new RuntimeException('Isolated MySQL QA only.');
}

$directory = storage_path('app/phase14');
$path = $directory.'/fixture-state.json';
if (! is_dir($directory)) {
    mkdir($directory, 0700, true);
}

function evidence(array $state): void
{
    echo json_encode($state, JSON_THROW_ON_ERROR);
}

$command = $argv[1] ?? 'inspect';
if ($command === 'schema') {
    if (is_file($path) || AdConfiguration::exists()) {
        throw new RuntimeException('Schema QA requires an empty isolated advertisement inventory.');
    }
    $options = ['--path' => ['database/migrations/2026_12_05_000119_extend_advertising_inventory.php'], '--force' => true];
    $before = DB::table('migrations')->count();
    $tables = count(Schema::getTables());
    $fingerprint = DB::table('articles')->count();
    if (Artisan::call('migrate:rollback', $options + ['--step' => 1]) !== 0
        || Schema::hasColumn('ad_configurations', 'creative_media_id')
        || Schema::hasColumn('articles', 'advertising_review_hash')) {
        throw new RuntimeException('Scoped migration rollback failed.');
    }
    $rollback = DB::table('migrations')->count();
    if (Artisan::call('migrate', $options) !== 0 || DB::table('articles')->count() !== $fingerprint) {
        throw new RuntimeException('Scoped migration reapply failed.');
    }
    evidence([
        'database' => DB::connection()->getDatabaseName(), 'mysql' => DB::scalar('select version()'),
        'php' => PHP_VERSION, 'laravel' => app()->version(), 'migration_counts' => [$before, $rollback, DB::table('migrations')->count()],
        'table_counts' => [$tables, count(Schema::getTables())],
        'foreign_keys' => array_values(array_filter(Schema::getForeignKeys('ad_configurations'), fn ($key) => $key['foreign_table'] === 'media')),
        'index' => Schema::hasIndex('ad_configurations', 'ad_eligibility_index'),
        'placements' => AdPlacement::orderBy('id')->pluck('is_active', 'placement_key'),
    ]);
    exit;
}
if ($command === 'setup') {
    if (is_file($path) || AdConfiguration::exists() || Setting::where('key', AdSettings::KEY)->exists()) {
        throw new RuntimeException('Use an empty isolated Phase 14 fixture scope.');
    }
    (new FoundationReferenceSeeder)->run();
    $password = Str::password(24);
    $owner = User::factory()->create(['email' => 'phase14-browser@example.test', 'password' => $password]);
    $owner->roles()->attach(Role::where('key', 'owner')->sole()->id);
    $editor = User::factory()->create(['email' => 'phase14-editor@example.test', 'password' => $password]);
    $role = Role::create(['key' => 'phase14-browser-editor', 'name' => 'Isolated advertising editor', 'is_system' => false]);
    $role->permissions()->attach(Permission::where('key', 'articles.manage')->sole()->id);
    $editor->roles()->attach($role->id);
    $category = Category::factory()->create(['slug' => 'phase14-qa', 'default_name' => 'Synthetic editorial desk', 'is_active' => true]);
    foreach (['en', 'bn'] as $locale) {
        CategoryTranslation::create(['category_id' => $category->id, 'locale' => $locale, 'name' => $category->default_name, 'slug' => $category->slug, 'is_active' => true]);
    }
    $articleIds = [];
    $para = str_repeat('A synthetic paragraph for isolated newspaper layout validation. ', 5);
    foreach (['one', 'two', 'three'] as $name) {
        $article = Article::factory()->create([
            'author_id' => $owner->id, 'category_id' => $category->id, 'status' => 'published',
            'verification_status' => 'verified', 'published_at' => now()->subDay(), 'is_featured' => $name === 'one',
        ]);
        $articleIds[] = $article->id;
        foreach (['en', 'bn'] as $locale) {
            $article->translations()->create([
                'locale' => $locale, 'slug' => 'phase14-'.$name, 'headline' => 'Synthetic report '.$name, 'summary' => 'Isolated newspaper fixture.',
                'body' => "<p>First editorial paragraph. {$para}</p><p>Second editorial paragraph. {$para}</p>",
                'verification_status' => 'verified', 'robots_index' => true,
            ]);
        }
    }
    $creatives = [];
    foreach (['top', 'left', 'right', 'footer', 'inline'] as $slot) {
        $key = 'qa/phase14-'.$slot.'.png';
        $sidebar = in_array($slot, ['left', 'right'], true);
        $width = $sidebar ? 180 : 728;
        $height = $sidebar ? 220 : 90;
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, 223, 233, 242));
        imagestring($image, 3, 16, 28, strtoupper($slot).' QA CREATIVE', imagecolorallocate($image, 14, 36, 60));
        ob_start();
        imagepng($image);
        $content = ob_get_clean();
        Storage::disk('public')->put($key, $content);
        $creatives[$slot] = Media::factory()->create([
            'disk' => 'public', 'storage_key' => $key, 'original_filename' => basename($key),
            'visibility' => 'public', 'rights_status' => 'cleared', 'alt_text' => 'Synthetic '.$slot.' sponsor fixture',
            'mime_type' => 'image/png', 'byte_size' => strlen($content), 'width' => $width, 'height' => $height,
            'processing_status' => 'ready', 'uploaded_by' => $owner->id,
        ])->id;
    }
    $state = [
        'owner_id' => $owner->id, 'editor_id' => $editor->id, 'role_id' => $role->id, 'category_id' => $category->id,
        'article_ids' => $articleIds, 'creatives' => $creatives, 'email' => $owner->email, 'editor_email' => $editor->email,
        'password' => $password,
    ];
    file_put_contents($path, json_encode($state, JSON_THROW_ON_ERROR));
    evidence(['setup' => 'isolated', 'articles' => count($articleIds), 'creatives' => count($creatives)]);
    exit;
}

$state = json_decode(file_get_contents($path), true, 16, JSON_THROW_ON_ERROR);
if ($command === 'cache') {
    $cachePath = storage_path('framework/cache/phase14');
    config(['cache.stores.file.path' => $cachePath, 'cache.stores.file.lock_path' => $cachePath]);
    app('cache')->store('file')->clear();
    evidence(['isolated_rate_limit_cache_reset' => true]);
} elseif ($command === 'cleanup') {
    DB::transaction(function () use ($state): void {
        $actors = [$state['owner_id'], $state['editor_id']];
        AdConfiguration::whereIn('updated_by', $actors)->delete();
        AuditLog::whereIn('actor_id', $actors)->delete();
        Setting::where('key', AdSettings::KEY)->whereIn('updated_by', $actors)->delete();
        AdPlacement::whereIn('placement_key', array_keys(AdRegistry::PLACEMENTS))->update(['is_active' => false]);
        DB::table('sessions')->whereIn('user_id', $actors)->delete();
        DB::table('article_translations')->whereIn('article_id', $state['article_ids'])->delete();
        Article::whereIn('id', $state['article_ids'])->delete();
        CategoryTranslation::where('category_id', $state['category_id'])->delete();
        Category::whereKey($state['category_id'])->delete();
        Media::whereIn('id', $state['creatives'])->delete();
        User::whereIn('id', $actors)->delete();
        Role::whereKey($state['role_id'])->delete();
    });
    foreach (array_keys($state['creatives']) as $slot) {
        Storage::disk('public')->delete('qa/phase14-'.$slot.'.png');
    }
    unlink($path);
    evidence([
        'remaining_ads' => AdConfiguration::count(), 'remaining_controls' => Setting::where('key', AdSettings::KEY)->count(),
        'remaining_fixture_articles' => Article::whereIn('id', $state['article_ids'])->count(),
        'remaining_fixture_users' => User::whereIn('id', [$state['owner_id'], $state['editor_id']])->count(),
        'active_placements' => AdPlacement::where('is_active', true)->count(),
    ]);
} else {
    throw new InvalidArgumentException('Unknown isolated fixture command.');
}
