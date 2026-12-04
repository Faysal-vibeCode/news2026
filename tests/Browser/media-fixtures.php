<?php

use App\Exceptions\DomainConflictException;
use App\Models\Article;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Media;
use App\Models\Page;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Services\MediaLibraryService;
use Database\Seeders\FoundationReferenceSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

require dirname(__DIR__).'/bootstrap.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('testing') || DB::connection()->getDatabaseName() !== 'news_app_test') {
    throw new RuntimeException('Test isolation required.');
}
$out = storage_path('app/phase09');
config(['media.allow_local_test_storage' => true, 'filesystems.disks.r2' => ['driver' => 'local', 'root' => $out.'/objects-private', 'throw' => true], 'filesystems.disks.r2_public' => ['driver' => 'local', 'root' => $out.'/objects-public', 'url' => 'http://127.0.0.1:8009/qa-media', 'throw' => true]]);
$mode = $argv[1] ?? 'inspect';
$statePath = $out.'/fixture-state.json';
if ($mode === 'setup') {
    if (is_file($statePath)) {
        throw new RuntimeException('Existing fixture set must be cleaned first.');
    }
    $app->make(FoundationReferenceSeeder::class)->run();
    $password = bin2hex(random_bytes(20)).'Aa9!';
    $owner = User::factory()->create(['name' => 'Synthetic Media QA Reviewer', 'email' => 'media-qa@example.test', 'password' => $password]);
    $owner->roles()->attach(Role::where('key', 'owner')->firstOrFail());
    $category = Category::factory()->create(['slug' => 'synthetic-media-desk', 'default_name' => 'Synthetic Media Desk', 'is_active' => true]);
    foreach ([['source.jpg', 1200, 800, 'jpg'], ['replacement.png', 600, 400, 'png']] as [$name,$w,$h,$format]) {
        $image = imagecreatetruecolor($w, $h);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        for ($y = 0; $y < $h; $y++) {
            imageline($image, 0, $y, $w - 1, $y, imagecolorallocatealpha($image, $format === 'jpg' ? $y % 255 : 30, $format === 'jpg' ? 80 : $y % 255, 140, $format === 'png' ? 25 : 0));
        }
        if ($format === 'jpg') {
            imagejpeg($image, $out.'/'.$name, 95);
        } else {
            imagepng($image, $out.'/'.$name);
        }
    }
    file_put_contents($out.'/invalid.svg', '<svg onload="alert(1)"/>');
    file_put_contents($statePath, json_encode(['owner_id' => $owner->id, 'category_id' => $category->id], JSON_THROW_ON_ERROR));
    file_put_contents($out.'/browser-login.json', json_encode(['email' => $owner->email, 'password' => $password, 'category_id' => $category->id], JSON_THROW_ON_ERROR));
    echo json_encode(['database' => 'news_app_test', 'owner_id' => $owner->id, 'category_id' => $category->id]);
} elseif ($mode === 'cache-clear') {
    DB::table('cache')->delete();
    echo 'Isolated QA cache reset.';
} elseif ($mode === 'pagination') {
    $state = json_decode(file_get_contents($statePath), true);
    $owner = User::findOrFail($state['owner_id']);
    $image = imagecreatetruecolor(160, 100);
    ob_start();
    imagejpeg($image);
    $bytes = ob_get_clean();
    for ($i = 0; $i < 16; $i++) {
        $file = UploadedFile::fake()->createWithContent('synthetic-pagination-'.$i.'.jpg', $bytes);
        app(MediaLibraryService::class)->upload($file, ['upload_token' => (string) Str::uuid(), 'alt_text' => 'Synthetic pagination image '.$i, 'rights_status' => 'pending'], $owner);
    }
    echo 'Created 16 private local QA media records with actual objects.';
} elseif ($mode === 'concurrency-state') {
    $state = json_decode(file_get_contents($statePath), true);
    $media = Media::where('uploaded_by', $state['owner_id'])->where('visibility', 'private')->orderByDesc('id')->firstOrFail();
    echo json_encode(['id' => $media->id, 'version' => $media->lock_version]);
} elseif ($mode === 'concurrency-worker') {
    $state = json_decode(file_get_contents($statePath), true);
    $owner = User::findOrFail($state['owner_id']);
    $media = Media::findOrFail((int) $argv[2]);
    while (microtime(true) < (float) $argv[5]) {
        usleep(20000);
    }
    try {
        $changed = app(MediaLibraryService::class)->update($media, ['version' => (int) $argv[3], 'alt_text' => 'Synthetic concurrent editor '.$argv[4], 'rights_status' => $media->rights_status->value], $owner);
        echo json_encode(['worker' => $argv[4], 'result' => 'SAVED', 'version' => $changed->lock_version]);
    } catch (DomainConflictException) {
        echo json_encode(['worker' => $argv[4], 'result' => 'CONFLICT']);
    }
} elseif ($mode === 'cleanup') {
    $state = json_decode(file_get_contents($statePath), true);
    $owner = User::findOrFail($state['owner_id']);
    DB::transaction(function () use ($owner, $state): void {
        foreach (Article::where('author_id', $owner->id)->get() as $article) {
            $article->update(['current_revision_id' => null]);
            $article->publicationEvents()->delete();
            $article->sources()->delete();
            $article->translations()->delete();
            $article->revisions()->delete();
            $article->delete();
        }
        foreach (Page::where('route_key', 'like', 'page.synthetic-media%')->get() as $page) {
            $page->update(['current_revision_id' => null]);
            $page->translations()->delete();
            $page->revisions()->delete();
            $page->delete();
        }
        Setting::where('updated_by', $owner->id)->delete();
        foreach (Media::where('uploaded_by', $owner->id)->get() as $media) {
            app(MediaLibraryService::class)->delete($media, $media->lock_version, $owner);
        }
        AuditLog::where('actor_id', $owner->id)->delete();
        DB::table('sessions')->where('user_id', $owner->id)->delete();
        Category::whereKey($state['category_id'])->delete();
        $owner->delete();
        DB::table('cache')->delete();
    });
    unlink($out.'/browser-login.json');
    unlink($statePath);
    echo json_encode(['fixture_users' => User::whereKey($state['owner_id'])->count(), 'fixture_media' => Media::where('uploaded_by', $state['owner_id'])->count(), 'private_objects' => count(Storage::disk('r2')->allFiles()), 'public_objects' => count(Storage::disk('r2_public')->allFiles())]);
} else {
    $state = is_file($statePath) ? json_decode(file_get_contents($statePath), true) : [];
    $items = Media::where('uploaded_by', $state['owner_id'] ?? 0)->get();
    echo json_encode(['database' => DB::connection()->getDatabaseName(), 'media' => $items->map(fn ($m) => ['id' => $m->id, 'version' => $m->lock_version, 'visibility' => $m->visibility->value, 'manifest' => $m->variants_json, 'key' => $m->storage_key])->all(), 'state' => $state], JSON_THROW_ON_ERROR);
}
