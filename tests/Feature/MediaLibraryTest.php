<?php

namespace Tests\Feature;

use App\Exceptions\MediaStorageException;
use App\Models\Article;
use App\Models\ArticleRevision;
use App\Models\Media;
use App\Models\Page;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Services\MediaImageProcessor;
use App\Services\MediaLibraryService;
use App\Services\MediaObjectStorage;
use App\Services\MediaUsageService;
use App\Services\R2ConnectionService;
use App\Services\R2FilesystemFactory;
use App\Support\PublicMediaPresenter;
use Aws\Middleware;
use Aws\MockHandler;
use Aws\Result;
use Database\Seeders\FoundationReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class MediaLibraryTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('news_app_test', DB::connection()->getDatabaseName());
        $this->seed(FoundationReferenceSeeder::class);
        $this->owner = User::factory()->create();
        $this->owner->roles()->attach(Role::where('key', 'owner')->first());
        $this->actingAs($this->owner);
        config(['media.allow_local_test_storage' => true, 'filesystems.disks.r2.driver' => 'local', 'filesystems.disks.r2_public.driver' => 'local', 'filesystems.disks.r2_public.url' => 'http://localhost/storage/qa-public']);
        Storage::fake('r2');
        Storage::fake('r2_public');
    }

    private function image(string $format = 'jpg', int $width = 800, int $height = 500): UploadedFile
    {
        $image = imagecreatetruecolor($width, $height);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        for ($y = 0; $y < $height; $y++) {
            imageline($image, 0, $y, $width - 1, $y, imagecolorallocatealpha($image, $y % 255, 80, 120, $format === 'png' ? 30 : 0));
        }
        ob_start();
        match ($format) {
            'jpg' => imagejpeg($image, null, 95),'png' => imagepng($image),'webp' => imagewebp($image, null, 90),'avif' => imageavif($image, null, 80)
        };
        $bytes = ob_get_clean();
        unset($image);

        return UploadedFile::fake()->createWithContent('synthetic-image.'.$format, $bytes);
    }

    private function data(array $extra = []): array
    {
        return array_replace(['upload_token' => (string) Str::uuid(), 'alt_text' => 'Synthetic gradient fixture', 'caption' => 'Synthetic media QA only.', 'rights_status' => 'cleared', 'rights_source' => 'Generated locally for isolated QA.'], $extra);
    }

    private function upload(): Media
    {
        return app(MediaLibraryService::class)->upload($this->image(), $this->data(), $this->owner);
    }

    private function publicMedia(): Media
    {
        $media = $this->upload();

        return app(MediaLibraryService::class)->release($media, $media->lock_version, $this->owner);
    }

    public function test_r2_is_not_configured_or_claimed_live_from_simulated_storage(): void
    {
        $this->assertSame('LOCAL TEST ONLY', app(R2ConnectionService::class)->status()['status']);
        config(['media.allow_local_test_storage' => false]);
        $this->assertSame('NOT CONFIGURED', app(R2ConnectionService::class)->status()['status']);
        $this->post('/admin/editor-images/storage/verify', ['confirm' => 'yes'])->assertSessionHasErrors('storage');
        $this->get('/admin/editor-images/storage')->assertOk()->assertSee('NOT CONFIGURED');
        $this->assertSame(0, Media::count());
    }

    public function test_upload_persists_private_sanitized_variants_and_is_idempotent(): void
    {
        $file = $this->image();
        $data = $this->data();
        $this->post('/admin/editor-images', $data + ['file' => $file])->assertSessionHasNoErrors()->assertRedirect();
        $media = Media::firstOrFail();
        $this->assertSame('private', $media->visibility->value);
        $this->assertNull(PublicMediaPresenter::publicUrl($media));
        $this->assertGreaterThan(1, count($media->variants_json['files']));
        foreach ($media->variants_json['files'] as $variant) {
            $this->assertLessThanOrEqual(800, $variant['width']);
            $bytes = Storage::disk('r2')->get($variant['key']);
            $this->assertSame($variant['checksum'], hash('sha256', $bytes));
            $this->assertSame([$variant['width'], $variant['height']], array_slice(getimagesizefromstring($bytes), 0, 2));
        }
        $this->post('/admin/editor-images', $data + ['file' => $file])->assertSessionHasNoErrors();
        $this->assertSame(1, Media::count());
        $this->assertSame(0, count(Storage::disk('r2_public')->allFiles()));
        $this->get('/admin/editor-images/'.$media->id.'/preview')->assertOk()->assertHeader('Content-Type', 'image/jpeg')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_actual_jpeg_png_webp_avif_roundtrips_preserve_aspect_and_transparency(): void
    {
        $capabilities = app(MediaImageProcessor::class)->capabilities();
        foreach (['jpg', 'png', 'webp', 'avif'] as $format) {
            $this->assertTrue($capabilities[$format]['decode']);
            $this->assertTrue($capabilities[$format]['encode']);
            $processed = app(MediaImageProcessor::class)->process($this->image($format, 300, 180));
            $this->assertSame(300, $processed['width']);
            $this->assertSame(180, $processed['height']);
            $this->assertGreaterThan(0, $processed['processing_ms']);
            foreach ($processed['files'] as $variant) {
                $decoded = imagecreatefromstring($variant['content']);
                $this->assertNotFalse($decoded);
                $this->assertEqualsWithDelta(5 / 3, imagesx($decoded) / imagesy($decoded), 0.02);
                if ($format === 'png' && $variant['format'] === 'png') {
                    $this->assertGreaterThan(0, (imagecolorat($decoded, 0, 0) >> 24) & 127);
                }
            }
        }
    }

    public function test_exif_orientation_is_corrected_and_not_retained(): void
    {
        $file = $this->image('jpg', 100, 60);
        $bytes = file_get_contents($file->getRealPath());
        $exif = "Exif\0\0II\x2A\0\x08\0\0\0\x01\0\x12\x01\x03\0\x01\0\0\0\x06\0\0\0\0\0\0\0";
        $oriented = UploadedFile::fake()->createWithContent('oriented.jpg', substr($bytes, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($bytes, 2));
        $processed = app(MediaImageProcessor::class)->process($oriented);
        $this->assertSame(60, $processed['width']);
        $this->assertSame(100, $processed['height']);
        foreach ($processed['files'] as $variant) {
            $this->assertStringNotContainsString('Exif', $variant['content']);
        }
    }

    public function test_mime_spoofing_executable_svg_corrupt_oversized_and_pixel_bombs_are_rejected(): void
    {
        $image = $this->image();
        $jpeg = file_get_contents($image->getRealPath());
        foreach ([['attack.php.jpg', $jpeg], ['fake.png', $jpeg], ['malicious.svg', '<svg onload="evil()"/>'], ['bad.jpg', 'not an image']] as [$name,$bytes]) {
            $this->post('/admin/editor-images', $this->data() + ['file' => UploadedFile::fake()->createWithContent($name, $bytes)])->assertSessionHasErrors('file');
        }
        $this->post('/admin/editor-images', $this->data() + ['file' => UploadedFile::fake()->create('huge.jpg', 3000, 'image/jpeg')])->assertSessionHasErrors('file');
        config(['media.max_pixels' => 100]);
        $this->post('/admin/editor-images', $this->data() + ['file' => $this->image('jpg', 20, 20)])->assertSessionHasErrors('file');
        $this->assertSame(0, Media::count());
        $this->assertSame([], Storage::disk('r2')->allFiles());
    }

    public function test_public_release_requires_rights_and_uses_public_derivatives_only(): void
    {
        $media = app(MediaLibraryService::class)->upload($this->image(), $this->data(['rights_status' => 'pending']), $this->owner);
        $this->post('/admin/editor-images/'.$media->id.'/actions/release', ['version' => $media->lock_version, 'confirm' => 'yes'])->assertSessionHasErrors('rights_status');
        $this->put('/admin/editor-images/'.$media->id, $this->data(['version' => $media->lock_version]))->assertSessionHasNoErrors();
        $media->refresh();
        $this->post('/admin/editor-images/'.$media->id.'/actions/release', ['version' => $media->lock_version, 'confirm' => 'yes'])->assertSessionHasNoErrors();
        $media->refresh();
        $set = PublicMediaPresenter::imageSet($media);
        $this->assertStringContainsString('/storage/qa-public/media/', $set['url']);
        $this->assertNotEmpty($set['srcsets']);
        $this->assertSame('r2', $media->disk);
        Storage::disk('r2')->assertExists($media->storage_key);
        foreach ($media->variants_json['files'] as $variant) {
            $this->assertSame('r2_public', $variant['disk']);
            Storage::disk('r2_public')->assertExists($variant['key']);
        }
        $this->put('/admin/editor-images/'.$media->id, ['version' => $media->lock_version, 'rights_status' => 'restricted', 'alt_text' => ''])->assertSessionHasErrors('rights_status');
    }

    public function test_replacement_versions_urls_preserves_old_objects_and_rejects_stale_edits(): void
    {
        $media = $this->publicMedia();
        $oldUrl = PublicMediaPresenter::publicUrl($media);
        $oldKey = $media->storage_key;
        $oldVersion = $media->lock_version;
        $this->post('/admin/editor-images/'.$media->id.'/replace', ['file' => $this->image('png', 500, 300), 'version' => $oldVersion, 'rights_status' => 'cleared'])->assertSessionHasNoErrors();
        $media->refresh();
        $this->assertNotSame($oldUrl, PublicMediaPresenter::publicUrl($media));
        Storage::disk('r2')->assertExists($oldKey);
        $this->assertNotEmpty($media->retired_objects_json);
        $this->putJson('/admin/editor-images/'.$media->id, ['version' => $oldVersion, 'rights_status' => 'cleared', 'alt_text' => 'Stale'])->assertConflict();
    }

    public function test_database_failure_compensates_known_new_objects(): void
    {
        Media::creating(function (): void {
            throw new \RuntimeException('Synthetic database persistence failure');
        });
        try {
            app(MediaLibraryService::class)->upload($this->image(), $this->data(), $this->owner);
            $this->fail('Expected failure.');
        } catch (\RuntimeException $error) {
            $this->assertSame('Synthetic database persistence failure', $error->getMessage());
        } finally {
            Media::flushEventListeners();
        }
        $this->assertSame([], Storage::disk('r2')->allFiles());
        $this->assertSame(0, Media::count());
        $directory = storage_path('app/private/media-recovery');
        $before = glob($directory.'/*.json') ?: [];
        $storage = \Mockery::mock(MediaObjectStorage::class)->makePartial();
        $storage->shouldReceive('delete')->once()->andThrow(new MediaStorageException('DELETE FAILED'));
        $reports = [];
        try {
            $storage->compensate([['disk' => 'r2', 'key' => 'media/synthetic-recovery/160.jpg']], 'synthetic-unit-test');
            $reports = array_values(array_diff(glob($directory.'/*.json') ?: [], $before));
            $this->assertCount(1, $reports);
            $journal = json_decode(file_get_contents($reports[0]), true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame('cleanup_required', $journal['status']);
            $this->assertSame('synthetic-unit-test', $journal['operation']);
            $this->assertNotEmpty($storage->pendingRecovery());
        } finally {
            foreach ($reports as $report) {
                unlink($report);
            }
        }
    }

    public function test_storage_failure_does_not_replace_current_media(): void
    {
        $media = $this->publicMedia();
        $old = $media->storage_key;
        $storage = \Mockery::mock(MediaObjectStorage::class)->makePartial();
        $storage->shouldReceive('write')->andThrow(new MediaStorageException('UPLOAD FAILED'));
        $this->app->instance(MediaObjectStorage::class, $storage);
        $this->post('/admin/editor-images/'.$media->id.'/replace', ['file' => $this->image(), 'version' => $media->lock_version, 'rights_status' => 'cleared'])->assertSessionHasErrors('storage');
        $this->assertSame($old, $media->refresh()->storage_key);
        Storage::disk('r2')->assertExists($old);
    }

    public function test_used_media_in_settings_and_retained_revisions_cannot_be_deleted(): void
    {
        $media = $this->publicMedia();
        Setting::create(['key' => 'site.logo_media_id', 'group' => 'content', 'value_type' => 'media_id', 'value' => (string) $media->id, 'scope_key' => 'global']);
        $this->post('/admin/editor-images/'.$media->id.'/actions/delete', ['version' => $media->lock_version, 'confirm' => 'yes'])->assertSessionHasErrors('media');
        Setting::where('key', 'site.logo_media_id')->delete();
        $article = Article::factory()->create();
        ArticleRevision::factory()->create(['article_id' => $article->id, 'snapshot_json' => ['article' => ['featured_media_id' => (string) $media->id]]]);
        $this->assertNotEmpty(app(MediaUsageService::class)->references($media));
        $this->post('/admin/editor-images/'.$media->id.'/actions/delete', ['version' => $media->lock_version, 'confirm' => 'yes'])->assertSessionHasErrors('media');
        Storage::disk('r2')->assertExists($media->storage_key);
    }

    public function test_unused_deletion_cleans_all_versions_and_failed_deletion_is_retryable(): void
    {
        $media = $this->publicMedia();
        $objects = app(MediaLibraryService::class)->allObjects($media);
        $storage = \Mockery::mock(MediaObjectStorage::class)->makePartial();
        $storage->shouldReceive('delete')->once()->andThrow(new MediaStorageException('DELETE FAILED'));
        $this->app->instance(MediaObjectStorage::class, $storage);
        $this->post('/admin/editor-images/'.$media->id.'/actions/delete', ['version' => $media->lock_version, 'confirm' => 'yes'])->assertSessionHasErrors('storage');
        $this->assertSame('delete_failed', $media->refresh()->processing_status);
        $this->app->instance(MediaObjectStorage::class, new MediaObjectStorage);
        $this->post('/admin/editor-images/'.$media->id.'/actions/delete', ['version' => $media->lock_version, 'confirm' => 'yes'])->assertSessionHasNoErrors();
        $this->assertNull($media->fresh());
        foreach ($objects as $object) {
            Storage::disk($object['disk'])->assertMissing($object['key']);
        }
    }

    public function test_private_preview_permissions_input_allowlists_and_picker_markup(): void
    {
        $media = $this->upload();
        foreach (['/admin/editor-images/create', '/admin/editor-images/'.$media->id.'/edit', '/admin/editor-images/select?picker=featured_media_id', '/admin/editor-images/storage'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('href="#"', false);
        }
        $this->get('/admin/media/create')->assertNotFound();
        $this->get('/admin/media/'.$media->id.'/preview')->assertNotFound();
        $this->get('/admin/editor-images')->assertMethodNotAllowed();
        $this->get('/admin/editor-images/select?picker=featured_media_id')->assertSee('data-media-select="'.$media->id.'"', false);
        $this->put('/admin/editor-images/'.$media->id, ['version' => $media->lock_version, 'alt_text' => '<script>evil()</script>', 'rights_status' => 'cleared', 'storage_key' => '../../secret'])->assertSessionHasErrors(['alt_text', 'storage_key']);
        $this->getJson('/admin/editor-images/select')->assertUnprocessable()->assertJsonValidationErrors('picker');
        $this->getJson('/admin/editor-images/select?picker=featured_media_id&mime=executable')->assertUnprocessable();
        $other = User::factory()->create();
        $editor = Role::where('key', 'editor')->firstOrFail();
        $editor->permissions()->attach(Permission::where('key', 'articles.manage')->firstOrFail());
        $other->roles()->attach($editor);
        $this->flushSession();
        $this->actingAs($other)->withSession(['password_hash_web' => $other->getAuthPassword()]);
        $this->getJson('/admin/editor-images/'.$media->id.'/preview')->assertForbidden();
        $this->getJson('/admin/editor-images/select?picker=featured_media_id')->assertForbidden();
        $this->postJson('/admin/editor-images', [])->assertForbidden();
        $this->assertFalse(app(MediaObjectStorage::class)->safeKey('../../private.php'));
        $this->assertFalse(app(MediaObjectStorage::class)->safeKey('media/a/evil.svg'));
    }

    public function test_report_only_reconciliation_reports_missing_objects_without_deletion(): void
    {
        $media = $this->upload();
        Storage::disk('r2')->delete($media->storage_key);
        $this->post('/admin/editor-images/reconcile', ['after' => 0])->assertSessionHas('reconciliation')->assertRedirect();
        $this->assertNotNull($media->fresh());
        $this->assertNotEmpty(session('reconciliation'));
    }

    public function test_s3_native_adapter_strips_acl_without_network_requests(): void
    {
        $mock = new MockHandler([new Result(['ETag' => 'synthetic'])]);
        $disk = app(R2FilesystemFactory::class)->make(['key' => 'synthetic-key', 'secret' => 'synthetic-secret', 'bucket' => 'synthetic-private', 'endpoint' => 'https://'.str_repeat('a', 32).'.r2.cloudflarestorage.com', 'region' => 'auto', 'version' => 'latest', 'handler' => $mock, 'throw' => true]);
        $seen = [];
        $disk->getClient()->getHandlerList()->appendBuild(Middleware::tap(function ($command) use (&$seen): void {
            $seen[] = $command->toArray();
        }));
        $this->assertTrue($disk->put('connection-tests/synthetic/probe.txt', 'test', ['ContentType' => 'text/plain', 'CacheControl' => 'private, no-store']));
        $this->assertNotEmpty($seen);
        $this->assertArrayNotHasKey('ACL', $seen[0]);
    }

    public function test_page_private_draft_publication_missing_object_and_retained_references(): void
    {
        $media = $this->upload();
        $this->post('/admin/pages', ['revision_id' => 0, 'locale' => 'en', 'page_group' => 'public', 'title' => 'Synthetic media page', 'slug' => 'synthetic-media-page', 'body_sanitized' => '<p>Synthetic fixture.</p>', 'change_note' => 'Synthetic media revision.', 'robots_directive' => 'noindex,nofollow', 'featured_media_id' => $media->id])->assertSessionHasNoErrors();
        $page = Page::where('route_key', 'page.synthetic-media-page')->firstOrFail();
        $this->get('/admin/pages/'.$page->id.'/edit')->assertOk()->assertSee('Synthetic gradient fixture');
        $data = ['revision_id' => $page->current_revision_id, 'confirm' => 'yes', 'notes' => 'Synthetic QA review.'];
        $this->post('/admin/pages/'.$page->id.'/actions/publish', $data)->assertSessionHasErrors('featured_media_id');
        $media = app(MediaLibraryService::class)->release($media, $media->lock_version, $this->owner);
        $this->post('/admin/pages/'.$page->id.'/actions/publish', $data)->assertSessionHasNoErrors();
        $this->get('/pages/synthetic-media-page')->assertOk()->assertSee('<picture', false)->assertSee('srcset=', false);
        $types = array_column(app(MediaUsageService::class)->references($media), 'type');
        $this->assertContains('PageRevision', $types);
        $this->assertContains('PageSection', $types);
        $this->post('/admin/editor-images/'.$media->id.'/actions/delete', ['version' => $media->lock_version, 'confirm' => 'yes'])->assertSessionHasErrors('media');
        $file = collect($media->variants_json['files'])->first(fn ($file) => $file['width'] === $media->width && $file['format'] === $media->variants_json['fallback']);
        Storage::disk($file['disk'])->delete($file['key']);
        $this->put('/admin/settings/branding', ['logo_media_id' => $media->id])->assertSessionHasErrors('featured_media_id');
    }

    public function test_public_manifest_rendering_performs_no_storage_api_reads(): void
    {
        $media = $this->publicMedia();
        Storage::shouldReceive('disk')->never();
        $this->assertNotEmpty(PublicMediaPresenter::imageSet($media)['srcsets']);
    }

    public function test_configured_storage_requires_valid_endpoint_and_explicit_bucket_separation(): void
    {
        config(['media.allow_local_test_storage' => false, 'media.private_bucket_confirmed' => true]);
        $private = ['driver' => 'r2', 'key' => 'synthetic-key', 'secret' => 'synthetic-secret', 'bucket' => 'synthetic-private', 'endpoint' => 'https://'.str_repeat('a', 32).'.r2.cloudflarestorage.com'];
        config(['filesystems.disks.r2' => $private, 'filesystems.disks.r2_public' => $private + ['url' => 'https://media.example.test']]);
        $objects = app(MediaObjectStorage::class);
        $this->assertSame('NOT VERIFIED', $objects->configuration()['status']);
        $this->assertSame('PUBLIC DELIVERY NOT CONFIGURED', $objects->configuration(true)['status']);
        config(['filesystems.disks.r2_public.bucket' => 'synthetic-public']);
        $this->assertSame('NOT VERIFIED', $objects->configuration(true)['status']);
        config(['filesystems.disks.r2.driver' => 'local']);
        $this->assertSame('INVALID STORAGE DRIVER', $objects->configuration()['status']);
        config(['filesystems.disks.r2.driver' => 'r2']);
        config(['filesystems.disks.r2.endpoint' => 'https://user:secret@untrusted.example.test/path']);
        $this->assertSame('INVALID ENDPOINT', $objects->configuration()['status']);
        config(['filesystems.disks.r2' => $private, 'media.private_bucket_confirmed' => false]);
        $this->assertSame('PRIVATE BUCKET NOT CONFIRMED', $objects->configuration()['status']);
    }
}
