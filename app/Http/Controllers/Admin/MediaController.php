<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\MediaStorageException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Media\UpdateMediaRequest;
use App\Http\Requests\Admin\Media\UploadMediaRequest;
use App\Models\Media;
use App\Services\AuditLogService;
use App\Services\MediaImageProcessor;
use App\Services\MediaLibraryService;
use App\Services\MediaObjectStorage;
use App\Services\MediaUsageService;
use App\Services\R2ConnectionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MediaController extends Controller
{
    public function picker(Request $request)
    {
        $formats = array_keys(MediaImageProcessor::FORMATS);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'mime' => ['nullable', Rule::in($formats)],
            'visibility' => ['nullable', Rule::in(['public', 'private'])],
            'page' => ['nullable', 'integer', 'between:1,10000'],
            'picker' => ['required', Rule::in(['featured_media_id', 'og_image_media_id', 'logo_media_id', 'favicon_media_id'])],
        ]);
        $picker = $filters['picker'];
        $media = Media::query()->where('processing_status', 'ready')->whereIn('mime_type', $formats)
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($q) => $q->where('original_filename', 'like', '%'.addcslashes($term, '\\%_').'%')->orWhere('alt_text', 'like', '%'.addcslashes($term, '\\%_').'%')))
            ->when($filters['mime'] ?? null, fn ($q, $v) => $q->where('mime_type', $v))->when($filters['visibility'] ?? null, fn ($q, $v) => $q->where('visibility', $v))
            ->when(in_array($picker, ['logo_media_id', 'favicon_media_id']), fn ($q) => $q->where('visibility', 'public')->where('rights_status', 'cleared'))
            ->orderByDesc('id')->paginate(15)->withQueryString();

        return view('admin.media.picker', compact('media', 'filters', 'picker'));
    }

    public function create(MediaImageProcessor $images)
    {
        return view('admin.media.upload', ['token' => (string) Str::uuid(), 'capabilities' => $images->capabilities()]);
    }

    public function store(UploadMediaRequest $request, MediaLibraryService $library)
    {
        try {
            $media = $library->upload($request->file('file'), $request->validated(), $request->user());
        } catch (MediaStorageException $error) {
            return back()->withInput($request->except('file'))->withErrors(['storage' => $error->category.': '.$error->getMessage()]);
        }

        return to_route('admin.media.edit', $media)->with('status', 'Image uploaded to private storage. Review rights and metadata before public release.');
    }

    public function edit(Media $media, MediaUsageService $usage)
    {
        return view('admin.media.edit', compact('media') + ['usage' => $usage->references($media)]);
    }

    public function update(UpdateMediaRequest $request, Media $media, MediaLibraryService $library)
    {
        $library->update($media, $request->validated(), $request->user());

        return to_route('admin.media.edit', $media)->with('status', 'Media metadata saved.');
    }

    public function replace(UploadMediaRequest $request, Media $media, MediaLibraryService $library)
    {
        try {
            $library->replace($media, $request->file('file'), $request->integer('version'), $request->user());
        } catch (MediaStorageException $error) {
            return back()->withErrors(['storage' => $error->category.': '.$error->getMessage()]);
        }

        return to_route('admin.media.edit', $media)->with('status', 'Image replaced using new object URLs. Previous objects were retained.');
    }

    public function action(Request $request, Media $media, string $action, MediaLibraryService $library)
    {
        $data = $request->validate(['version' => ['required', 'integer', 'min:1'], 'confirm' => ['required', Rule::in(['yes'])]]);
        try {
            if ($action === 'release') {
                $library->release($media, $data['version'], $request->user());
            } else {
                $library->delete($media, $data['version'], $request->user());
            }
        } catch (MediaStorageException $error) {
            return back()->withErrors(['storage' => $error->category.': '.$error->getMessage()]);
        }

        return $action === 'release' ? to_route('admin.media.edit', $media)->with('status', 'Media released to public delivery.') : to_route('admin.dashboard')->with('status', 'Unused media objects and metadata deleted.');
    }

    public function preview(Media $media, MediaObjectStorage $objects)
    {
        abort_unless(in_array($media->processing_status, ['ready', 'delete_failed'], true), 404);
        $variant = collect($media->variants_json['files'] ?? [])->sortBy('width')->first();
        $disk = $variant['disk'] ?? $media->disk;
        $key = $variant['key'] ?? $media->storage_key;
        abort_unless(in_array($disk, ['public', config('media.private_disk'), config('media.public_disk')], true), 404);
        abort_if(str_contains($key, '..') || str_starts_with($key, '/') || str_contains($key, '\\'), 404);
        try {
            $stream = Storage::disk($disk)->readStream($key);
            abort_unless(is_resource($stream), 404);
        } catch (\Throwable) {
            abort(503, 'Media preview unavailable.');
        }
        $mime = $variant['mime'] ?? $media->mime_type;
        abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/avif'], true), 404);

        return response()->stream(function () use ($stream): void {
            try {
                fpassthru($stream);
            } finally {
                fclose($stream);
            }
        }, 200, ['Content-Type' => $mime, 'Content-Disposition' => 'inline', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function storage(R2ConnectionService $connection, MediaImageProcessor $images)
    {
        Gate::authorize('settings.manage');

        return view('admin.media.storage', ['storageStatus' => $connection->status(), 'capabilities' => $images->capabilities(), 'limits' => ['upload_max_filesize' => ini_get('upload_max_filesize'), 'post_max_size' => ini_get('post_max_size'), 'memory_limit' => ini_get('memory_limit'), 'max_execution_time' => ini_get('max_execution_time')]]);
    }

    public function verify(Request $request, R2ConnectionService $connection)
    {
        Gate::authorize('settings.manage');
        $request->validate(['confirm' => ['required', Rule::in(['yes'])]]);
        try {
            $result = $connection->verify();
        } catch (MediaStorageException $error) {
            return back()->withErrors(['storage' => $error->category]);
        }

        return to_route('admin.media.storage')->with('status', 'Storage verification: '.$result['status']);
    }

    public function reconcile(Request $request, MediaLibraryService $library, MediaObjectStorage $objects)
    {
        $data = $request->validate(['after' => ['nullable', 'integer', 'min:0']]);
        $objects->assertConfigured();
        $findings = [];
        foreach (Media::where('id', '>', (int) ($data['after'] ?? 0))->orderBy('id')->limit(20)->get() as $media) {
            if (! $media->variants_json) {
                $findings[] = ['media_id' => $media->id, 'status' => 'legacy unmanaged record; manual review required'];

                continue;
            }
            foreach ($library->allObjects($media) as $object) {
                try {
                    if (! Storage::disk($object['disk'])->exists($object['key'])) {
                        $findings[] = ['media_id' => $media->id, 'status' => 'missing object'];
                    }
                } catch (\Throwable) {
                    $findings[] = ['media_id' => $media->id, 'status' => 'storage unavailable'];
                }
            }
        }
        foreach ($objects->pendingRecovery() as $recovery) {
            $findings[] = ['media_id' => null, 'status' => 'pending recovery report '.$recovery['report'].' ('.$recovery['objects'].' known objects); manual review required'];
        }
        app(AuditLogService::class)->record('media.reconciliation_report', 'media', null, ['findings' => count($findings)], $request->user()->id);

        return back()->with('reconciliation', $findings)->with('status', 'Report-only reconciliation completed for up to 20 records. No object was deleted.');
    }
}
