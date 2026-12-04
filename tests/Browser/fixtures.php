<?php

use App\Enums\ArticleStatus;
use App\Exceptions\DomainConflictException;
use App\Models\Article;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Media;
use App\Models\Page;
use App\Models\PublicationEvent;
use App\Models\Role;
use App\Models\User;
use App\Services\ArticleCmsService;
use Database\Seeders\FoundationReferenceSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

require dirname(__DIR__).'/bootstrap.php';

$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('testing') || DB::connection()->getDatabaseName() !== 'news_app_test') {
    throw new RuntimeException('Refusing to modify a non-test database.');
}

$mode = $argv[1] ?? 'inspect';
$statePath = storage_path('app/phase08/fixture-state.json');
if ($mode === 'setup') {
    if (is_file($statePath)) {
        throw new RuntimeException('Clean the existing QA fixtures before creating another set.');
    }
    $app->make(FoundationReferenceSeeder::class)->run();
    $password = bin2hex(random_bytes(20)).'aA9!';
    $owner = User::factory()->create(['name' => 'Synthetic CMS Browser Reviewer', 'email' => 'cms-browser@example.test', 'password' => $password]);
    $owner->roles()->attach(Role::where('key', 'owner')->firstOrFail());
    $imageKey = 'cms-qa-'.bin2hex(random_bytes(8)).'.png';
    Storage::disk('public')->put($imageKey, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lZsAAAAASUVORK5CYII='));
    $image = Media::factory()->create(['disk' => 'public', 'storage_key' => $imageKey, 'visibility' => 'public', 'rights_status' => 'cleared', 'alt_text' => 'Synthetic QA pixel', 'mime_type' => 'image/png', 'uploaded_by' => $owner->id]);
    $state = ['owner_id' => $owner->id, 'image_id' => $image->id, 'image_key' => $imageKey, 'baseline_pages' => Page::pluck('id')->all()];
    file_put_contents($statePath, json_encode($state, JSON_THROW_ON_ERROR));
    // The ephemeral browser login is a private runtime file, removed by cleanup.
    file_put_contents(storage_path('app/phase08/browser-login.json'), json_encode(['email' => $owner->email, 'password' => $password, 'image_id' => $image->id], JSON_THROW_ON_ERROR));
    echo json_encode(['database' => DB::connection()->getDatabaseName(), 'owner_id' => $owner->id, 'image_id' => $image->id]);
} elseif ($mode === 'concurrency-setup') {
    $state = json_decode(file_get_contents($statePath), true, flags: JSON_THROW_ON_ERROR);
    $owner = User::findOrFail($state['owner_id']);
    $category = Category::factory()->create(['slug' => 'synthetic-concurrency', 'default_name' => 'Synthetic concurrency', 'is_active' => true]);
    $article = $app->make(ArticleCmsService::class)->save(null, ['revision_id' => 0, 'locale' => 'en', 'headline' => '[SYNTHETIC CMS] Concurrency fixture', 'slug' => 'synthetic-concurrency', 'body' => '<p>Synthetic concurrency test only.</p>', 'author_id' => $owner->id, 'category_id' => $category->id, 'content_type' => 'news', 'featured_media_id' => $state['image_id'], 'is_featured' => false, 'is_story' => false, 'robots_index' => false, 'sources' => [['url' => 'https://evidence.example.test/concurrency', 'publisher_name' => 'Synthetic evidence fixture', 'source_type' => 'primary', 'retrieved_at' => now()->subMinute()->toDateTimeString(), 'evidence_excerpt' => 'Synthetic test evidence.', 'verification_notes' => 'Synthetic test verification.']]], $owner);
    foreach (['submit', 'verify', 'approve'] as $action) {
        $article = $app->make(ArticleCmsService::class)->action($article, $action, ['revision_id' => $article->current_revision_id, 'notes' => 'Synthetic review.'], $owner);
    }
    $state['concurrency_article_id'] = $article->id;
    $state['concurrency_revision_id'] = $article->current_revision_id;
    file_put_contents($statePath, json_encode($state, JSON_THROW_ON_ERROR));
    echo json_encode(['article_id' => $article->id, 'revision_id' => $article->current_revision_id]);
} elseif ($mode === 'concurrency-worker') {
    $state = json_decode(file_get_contents($statePath), true, flags: JSON_THROW_ON_ERROR);
    Article::updating(function (Article $article): void {
        if ($article->isDirty('status') && $article->status === ArticleStatus::Published) {
            usleep(400000);
        }
    });
    try {
        $app->make(ArticleCmsService::class)->action(Article::findOrFail($state['concurrency_article_id']), 'publish', ['revision_id' => $state['concurrency_revision_id']], User::findOrFail($state['owner_id']));
        echo 'published';
    } catch (DomainConflictException) {
        echo 'conflict';
    }
} elseif ($mode === 'clear-rate-limit') {
    DB::table('cache')->delete();
    echo 'Isolated test cache cleared.';
} elseif ($mode === 'pagination') {
    $state = json_decode(file_get_contents($statePath), true, flags: JSON_THROW_ON_ERROR);
    $owner = User::findOrFail($state['owner_id']);
    $category = Category::where('slug', 'synthetic-concurrency')->firstOrFail();
    for ($i = 0; $i < 16; $i++) {
        $app->make(ArticleCmsService::class)->save(null, ['revision_id' => 0, 'locale' => 'en', 'headline' => '[SYNTHETIC CMS] Pagination '.$i, 'slug' => 'synthetic-pagination-'.$i, 'body' => '', 'author_id' => $owner->id, 'category_id' => $category->id, 'content_type' => 'news', 'is_featured' => false, 'is_story' => false, 'robots_index' => false, 'sources' => []], $owner);
    }
    echo 'Sixteen synthetic drafts created in the isolated test database.';
} elseif ($mode === 'cleanup') {
    $state = json_decode(file_get_contents($statePath), true, flags: JSON_THROW_ON_ERROR);
    DB::transaction(function () use ($state): void {
        foreach (Article::where('author_id', $state['owner_id'])->get() as $article) {
            $article->update(['current_revision_id' => null]);
            $article->publicationEvents()->delete();
            $article->sources()->delete();
            $article->translations()->delete();
            $article->revisions()->delete();
            $article->delete();
        }
        foreach (Page::where('route_key', 'like', 'page.synthetic-%')->get() as $page) {
            $page->update(['current_revision_id' => null]);
            $page->translations()->delete();
            $page->revisions()->delete();
            $page->delete();
        }
        Category::where('slug', 'like', 'synthetic-%')->whereDoesntHave('articles')->delete();
        AuditLog::where('actor_id', $state['owner_id'])->delete();
        Media::whereKey($state['image_id'])->delete();
        DB::table('sessions')->where('user_id', $state['owner_id'])->delete();
        User::whereKey($state['owner_id'])->delete();
        DB::table('cache')->delete();
    });
    Storage::disk('public')->delete($state['image_key']);
    @unlink(storage_path('app/phase08/browser-login.json'));
    unlink($statePath);
    echo json_encode(['fixtures_remaining' => Article::where('author_id', $state['owner_id'])->count(), 'users_remaining' => User::whereKey($state['owner_id'])->count()]);
} else {
    $state = is_file($statePath) ? json_decode(file_get_contents($statePath), true, flags: JSON_THROW_ON_ERROR) : [];
    echo json_encode(['database' => DB::connection()->getDatabaseName(), 'version' => DB::selectOne('select version() as version')->version, 'articles' => Article::count(), 'events' => PublicationEvent::count(), 'state' => $state]);
}
