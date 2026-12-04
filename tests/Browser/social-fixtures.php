<?php

use App\Enums\SocialDeliveryStatus;
use App\Models\Article;
use App\Models\Category;
use App\Models\Media;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Setting;
use App\Models\SocialAccount;
use App\Models\SocialDelivery;
use App\Models\User;
use App\Services\Social\SocialDistribution;
use Database\Seeders\FoundationReferenceSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Support\SocialFixtures;

require dirname(__DIR__).'/bootstrap.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('testing') || DB::connection()->getDatabaseName() !== 'news_app_test') {
    throw new RuntimeException('Isolated QA only.');
}

$mode = $argv[1] ?? 'inspect';
$out = storage_path(getenv('SOCIAL_PHASE131_QA') === '1' ? 'app/phase13-1' : 'app/phase13');
$statePath = $out.'/fixture-state.json';
if (! is_dir($out)) {
    mkdir($out, 0700, true);
}
SocialFixtures::transport(connection: 'social_database');
config(['cache.default' => 'database']);

function result(array $value): void
{
    echo json_encode($value, JSON_THROW_ON_ERROR);
}

if ($mode === 'setup') {
    if (is_file($statePath) || SocialAccount::exists() || SocialDelivery::exists() || Setting::where('key', 'social.distribution')->exists() || DB::table('jobs')->where('queue', 'social')->exists()) {
        throw new RuntimeException('Use a clean isolated social fixture scope.');
    }
    (new FoundationReferenceSeeder)->run();
    $password = Str::password(24);
    $owner = User::factory()->create(['email' => 'phase13-browser@example.test', 'password' => $password]);
    $owner->roles()->attach(Role::where('key', 'owner')->firstOrFail());
    $editor = User::factory()->create(['email' => 'phase13-editor@example.test', 'password' => $password]);
    $editorRole = Role::create(['key' => 'phase13-editor-fixture', 'name' => 'Isolated Social QA Editor', 'is_system' => false]);
    $editorRole->permissions()->attach(Permission::where('key', 'articles.manage')->firstOrFail());
    $editor->roles()->attach($editorRole);
    $category = Category::factory()->create(['is_active' => true, 'default_name' => 'Synthetic social QA']);
    $pixel = 'qa/phase13-'.Str::lower(Str::random(12)).'.png';
    Storage::disk('public')->put($pixel, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lZsAAAAASUVORK5CYII='));
    $media = Media::factory()->create(['disk' => 'public', 'storage_key' => $pixel, 'visibility' => 'public', 'rights_status' => 'cleared', 'alt_text' => 'Synthetic test pixel', 'mime_type' => 'image/png', 'uploaded_by' => $owner->id]);
    $state = ['owner_id' => $owner->id, 'editor_id' => $editor->id, 'category_id' => $category->id, 'media_id' => $media->id, 'pixel' => $pixel];
    file_put_contents($statePath, json_encode($state, JSON_THROW_ON_ERROR));
    file_put_contents($out.'/browser-login.json', json_encode(['email' => $owner->email, 'editor_email' => $editor->email, 'password' => $password, 'category' => $category->id], JSON_THROW_ON_ERROR));
    result(['setup' => 'isolated']);
    exit;
}
$state = json_decode(file_get_contents($statePath), true, 16, JSON_THROW_ON_ERROR);
if ($mode === 'publish') {
    $slug = $argv[2] ?? '';
    if (! preg_match('/^synthetic-p13-[a-z-]+$/D', $slug)) {
        throw new RuntimeException('Use a synthetic fixture slug.');
    }
    if (($argv[3] ?? '') === 'recover') {
        Queue::fake();
    }
    $article = SocialFixtures::article(User::findOrFail($state['owner_id']), Category::findOrFail($state['category_id']), Media::findOrFail($state['media_id']), $slug);
    result(['article' => $article->id, 'event' => $article->publicationEvents()->sole()->id, 'queued' => DB::table('jobs')->where('queue', 'social')->count()]);
} elseif ($mode === 'scheduler') {
    foreach (app(Schedule::class)->events() as $event) {
        if ($event->description === 'news-social-tick') {
            $event->command = '"'.PHP_BINARY.'" "'.__FILE__.'" tick';
            $event->sendOutputTo($out.'/scheduler-command.txt');
            $event->createMutexNameUsing('phase13-fixture-schedule');
        } elseif (str_contains($event->command ?? '', 'news:')) {
            $event->when(static fn () => false);
        }
    }
    if (Artisan::call('schedule:run') !== 0) {
        throw new RuntimeException('Scheduler failed.');
    }
    file_put_contents($out.'/scheduler.txt', Artisan::output());
    result(json_decode(file_get_contents($out.'/scheduler-command.txt'), true, 16, JSON_THROW_ON_ERROR));
} elseif ($mode === 'tick') {
    Artisan::call('news:social-tick');
    echo Artisan::output();
} elseif ($mode === 'workers') {
    if (($argv[2] ?? '') === 'advance-media' && getenv('SOCIAL_PHASE131_QA') === '1') {
        Carbon::setTestNow(now()->addSeconds(75));
        app(SocialDistribution::class)->tick();
    }
    $processed = 0;
    while ($processed < 12 && DB::table('jobs')->where('queue', 'social')->exists()) {
        if (Artisan::call('queue:work', ['connection' => 'social_database', '--queue' => 'social', '--once' => true, '--tries' => 1, '--timeout' => 75]) !== 0) {
            throw new RuntimeException('Social queue worker failed.');
        }
        file_put_contents($out.'/worker.txt', Artisan::output(), FILE_APPEND);
        $processed++;
    }
    result(['worker_invocations' => $processed, 'remaining' => DB::table('jobs')->where('queue', 'social')->count()]);
} elseif ($mode === 'concurrent') {
    $delivery = SocialDelivery::whereKey((int) ($argv[2] ?? 0))->where('is_simulated', true)->firstOrFail();
    $start = (float) ($argv[3] ?? 0);
    if ($start > microtime(true) && $start - microtime(true) <= 5) {
        usleep((int) (($start - microtime(true)) * 1000000));
    }
    SocialFixtures::transport(function ($request) {
        if (str_ends_with($request->url(), '/sendMessage')) {
            usleep(700000);
        }
    });
    app(SocialDistribution::class)->deliver($delivery->id);
    result(['requests' => Http::recorded(fn ($request) => str_ends_with($request->url(), '/sendMessage'))->count()]);
} elseif ($mode === 'fanout') {
    result(['created' => app(SocialDistribution::class)->fanOut((int) ($argv[2] ?? 0))]);
} elseif ($mode === 'simulate-interruption') {
    $row = SocialDelivery::where('is_simulated', true)->where('status', SocialDeliveryStatus::Queued)
        ->whereHas('socialAccount', fn ($account) => $account->where('platform', 'x'))->latest('id')->firstOrFail();
    $row->update(['status' => SocialDeliveryStatus::Sending, 'attempt_count' => 1, 'attempt_started_at' => now()->subMinutes(4)]);
    app(SocialDistribution::class)->tick();
    result(['id' => $row->id, 'status' => $row->refresh()->status->value]);
} elseif ($mode === 'clear-admin-limit') {
    $key = md5('admin-sensitive'.hash('sha256', $state['owner_id'].'|127.0.0.1'));
    Cache::forget($key);
    Cache::forget($key.':timer');
    result(['isolated' => true]);
} elseif ($mode === 'cleanup') {
    DB::transaction(function () use ($state): void {
        foreach (Article::where('author_id', $state['owner_id'])->get() as $article) {
            $events = $article->publicationEvents()->pluck('id');
            $deliveries = SocialDelivery::whereIn('publication_event_id', $events)->where('is_simulated', true);
            DB::table('social_attempts')->whereIn('social_delivery_id', $deliveries->pluck('id'))->delete();
            $deliveries->delete();
            $article->publicationEvents()->delete();
            $article->update(['current_revision_id' => null]);
            $article->sources()->delete();
            $article->translations()->delete();
            $article->revisions()->delete();
            $article->delete();
        }
        SocialAccount::where('authorized_by', $state['owner_id'])->where('is_simulated', true)->delete();
        Setting::where('updated_by', $state['owner_id'])->delete();
        DB::table('navigation_items')->where('label', 'Fixture public profile')->delete();
        DB::table('audit_logs')->where('action', 'like', 'social.%')->delete();
        DB::table('audit_logs')->whereIn('actor_id', [$state['owner_id'], $state['editor_id']])->delete();
        DB::table('sessions')->whereIn('user_id', [$state['owner_id'], $state['editor_id']])->delete();
        DB::table('jobs')->where('queue', 'social')->delete();
        Media::whereKey($state['media_id'])->delete();
        Category::whereKey($state['category_id'])->delete();
        User::whereIn('id', [$state['owner_id'], $state['editor_id']])->delete();
        Role::where('key', 'phase13-editor-fixture')->delete();
        Cache::forget('phase13-fixture-schedule');
    });
    Storage::disk('public')->delete($state['pixel']);
    unlink($statePath);
    unlink($out.'/browser-login.json');
    result(['owner_fixtures' => User::whereIn('id', [$state['owner_id'], $state['editor_id']])->count(), 'accounts' => SocialAccount::count(), 'deliveries' => SocialDelivery::count(), 'oauth_attempts' => DB::table('social_oauth_attempts')->count()]);
} else {
    result(['accounts' => SocialAccount::orderBy('id')->get(['id', 'platform', 'permission_state', 'is_active']),
        'deliveries' => SocialDelivery::orderBy('id')->with('socialAccount:id,platform')->get(['id', 'publication_event_id', 'social_account_id', 'status', 'attempt_count', 'remote_post_id', 'provider_media_json']),
        'attempts' => DB::table('social_attempts')->count(), 'failed_jobs' => DB::table('failed_jobs')->where('queue', 'social')->count()]);
}
