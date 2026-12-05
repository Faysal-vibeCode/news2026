<?php

namespace App\Services;

use App\Enums\MediaVisibility;
use App\Exceptions\DomainConflictException;
use App\Exceptions\MediaStorageException;
use App\Models\Media;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class MediaLibraryService
{
    private const META = ['alt_text', 'caption', 'attribution', 'rights_source', 'rights_status'];

    public function __construct(private readonly MediaImageProcessor $images, private readonly MediaObjectStorage $objects, private readonly MediaUsageService $usage, private readonly AuditLogService $audit, private readonly SiteConfigurationService $site) {}

    public function upload(UploadedFile $file, array $data, User $actor, ?array $illustration = null): Media
    {
        Gate::forUser($actor)->authorize('media.manage');
        $uploadKey = hash('sha256', $actor->id.'|'.$data['upload_token']);
        if ($existing = Media::where('upload_key', $uploadKey)->first()) {
            return $existing;
        }
        $disk = $this->objects->assertConfigured();
        $processed = $this->images->process($file);
        if ($illustration !== null) {
            $processed['origin'] = 'ai_illustration';
            $processed['ai_illustration'] = $illustration;
        }
        $written = [];
        try {
            $manifest = $this->store($processed, $disk, false, $written);
            $main = $this->main($manifest);

            return DB::transaction(function () use ($data, $actor, $uploadKey, $disk, $manifest, $main, $file) {
                $media = Media::create(Arr::only($data, self::META) + ['disk' => $disk, 'storage_key' => $main['key'], 'original_filename' => $this->filename($file), 'mime_type' => $main['mime'], 'byte_size' => $main['bytes'], 'width' => $main['width'], 'height' => $main['height'], 'checksum_sha256' => $main['checksum'], 'visibility' => 'private', 'uploaded_by' => $actor->id, 'variants_json' => $manifest, 'processing_status' => 'ready', 'upload_key' => $uploadKey]);
                $this->audit->record('media.uploaded', 'media', $media->id, ['bytes' => $main['bytes'], 'visibility' => 'private'], $actor->id);

                return $media->refresh();
            });
        } catch (Throwable $error) {
            $this->objects->compensate($written, 'upload');
            // A replay racing the unique token may reuse the winner after its commit.
            if ($existing = Media::where('upload_key', $uploadKey)->first()) {
                return $existing;
            }
            if ($error instanceof QueryException) {
                throw new MediaStorageException('METADATA PERSISTENCE FAILED');
            }
            throw $error;
        }
    }

    public function update(Media $record, array $data, User $actor): Media
    {
        Gate::forUser($actor)->authorize('media.manage');

        return DB::transaction(function () use ($record, $data, $actor) {
            $media = $this->lock($record, $data['version']);
            if ($media->visibility === MediaVisibility::Public && (($data['rights_status'] ?? '') !== 'cleared' || ! trim($data['alt_text'] ?? ''))) {
                throw ValidationException::withMessages(['rights_status' => 'Public media needs cleared rights and descriptive alternative text.']);
            }
            $media->fill(Arr::only($data, self::META));
            $media->lock_version++;
            $media->save();
            $this->audit->record('media.metadata_updated', 'media', $media->id, [], $actor->id);
            DB::afterCommit(fn () => $this->site->invalidateAllPublicConfigCaches());

            return $media;
        });
    }

    public function release(Media $record, int $version, User $actor): Media
    {
        Gate::forUser($actor)->authorize('media.manage');
        if ($record->variants_json['ai_illustration']['simulated'] ?? false) {
            throw ValidationException::withMessages(['media' => 'Isolated AI image fixtures cannot be released.']);
        }
        if ($record->visibility === MediaVisibility::Public) {
            throw ValidationException::withMessages(['media' => 'This media is already public.']);
        }
        if ($record->rights_status->value !== 'cleared' || ! trim((string) $record->alt_text)) {
            throw ValidationException::withMessages(['rights_status' => 'Record cleared usage rights and descriptive alternative text before releasing an image.']);
        }
        $publicDisk = $this->objects->assertConfigured(true);
        $written = [];
        try {
            $manifest = $record->variants_json;
            if (empty($manifest['files'])) {
                throw ValidationException::withMessages(['media' => 'Legacy images must be securely replaced before release.']);
            }
            $prefix = 'media/'.now()->format('Y/m').'/'.Str::uuid();
            foreach ($manifest['files'] as &$variant) {
                if (! $this->objects->safeKey($variant['key'])) {
                    throw new MediaStorageException('UNSAFE OBJECT REFERENCE');
                }
                $bytes = Storage::disk($variant['disk'])->get($variant['key']);
                if (! hash_equals($variant['checksum'], hash('sha256', $bytes))) {
                    throw new MediaStorageException('OBJECT VERIFICATION FAILED');
                }
                $key = $prefix.'/'.$variant['width'].'.'.$variant['format'];
                $written[] = ['disk' => $publicDisk, 'key' => $key];
                $this->objects->write($publicDisk, $key, $bytes, $variant['mime'], true);
                $variant['disk'] = $publicDisk;
                $variant['key'] = $key;
            }
            unset($variant);

            return DB::transaction(function () use ($record, $version, $actor, $manifest) {
                $media = $this->lock($record, $version);
                if ($media->rights_status->value !== 'cleared' || ! trim((string) $media->alt_text)) {
                    throw new DomainConflictException('Media rights or metadata changed. Reload before release.');
                }
                $media->retired_objects_json = array_merge($media->retired_objects_json ?? [], $media->variants_json['files'] ?? []);
                $media->variants_json = $manifest;
                $media->visibility = MediaVisibility::Public;
                $media->lock_version++;
                $media->save();
                $this->audit->record('media.released', 'media', $media->id, ['visibility' => 'public'], $actor->id);

                return $media;
            });
        } catch (Throwable $error) {
            $this->objects->compensate($written, 'release');
            if ($error instanceof MediaStorageException || $error instanceof ValidationException || $error instanceof DomainConflictException) {
                throw $error;
            }
            throw $this->objects->sanitize($error);
        }
    }

    public function replace(Media $record, UploadedFile $file, int $version, User $actor): Media
    {
        Gate::forUser($actor)->authorize('media.manage');
        if (($record->variants_json['origin'] ?? null) === 'ai_illustration') {
            throw ValidationException::withMessages(['media' => 'Upload a separate asset to preserve the original illustration provenance.']);
        }
        $disk = $this->objects->assertConfigured();
        $public = $record->visibility === MediaVisibility::Public;
        if ($public) {
            $this->objects->assertConfigured(true);
        }
        $processed = $this->images->process($file);
        $written = [];
        try {
            $private = $this->store($processed, $disk, false, $written);
            $manifest = $public ? $this->store($processed, config('media.public_disk'), true, $written) : $private;
            $main = $this->main($private);

            return DB::transaction(function () use ($record, $version, $actor, $file, $disk, $manifest, $private, $main, $public) {
                $media = $this->lock($record, $version);
                if (($media->visibility === MediaVisibility::Public) !== $public) {
                    throw new DomainConflictException('Media visibility changed. Reload before replacement.');
                }
                $retired = array_merge($media->retired_objects_json ?? [], $media->variants_json['files'] ?? []);
                if ($this->objects->safeKey($media->storage_key)) {
                    $retired[] = ['disk' => $media->disk, 'key' => $media->storage_key];
                }
                if ($public) {
                    $retired = array_merge($retired, $private['files']);
                }
                $media->fill(['disk' => $disk, 'storage_key' => $main['key'], 'original_filename' => $this->filename($file), 'mime_type' => $main['mime'], 'byte_size' => $main['bytes'], 'width' => $main['width'], 'height' => $main['height'], 'checksum_sha256' => $main['checksum'], 'variants_json' => $manifest, 'retired_objects_json' => $retired]);
                $media->lock_version++;
                $media->save();
                $this->audit->record('media.replaced', 'media', $media->id, ['retained_old_objects' => count($retired)], $actor->id);
                DB::afterCommit(fn () => $this->site->invalidateAllPublicConfigCaches());

                return $media;
            });
        } catch (Throwable $error) {
            $this->objects->compensate($written, 'replacement');
            if ($error instanceof DomainConflictException) {
                throw $error;
            }
            throw $this->objects->sanitize($error);
        }
    }

    public function delete(Media $record, int $version, User $actor): void
    {
        Gate::forUser($actor)->authorize('media.manage');
        $this->objects->assertConfigured();
        $media = DB::transaction(function () use ($record, $version, $actor) {
            $media = Media::whereKey($record->id)->lockForUpdate()->firstOrFail();
            if ($media->lock_version !== $version) {
                throw new DomainConflictException('Media changed. Reload before deletion.');
            }
            if ($this->usage->references($media)) {
                throw ValidationException::withMessages(['media' => 'This media is referenced by content, settings or retained revisions and cannot be deleted.']);
            }
            if ($media->variants_json === null) {
                throw ValidationException::withMessages(['media' => 'Legacy objects are retained. Replace or reconcile them through an approved migration.']);
            }
            if (! in_array($media->processing_status, ['ready', 'delete_failed'], true)) {
                throw new DomainConflictException('Another media operation is in progress.');
            }
            $media->processing_status = 'deleting';
            $media->lock_version++;
            $media->save();
            $this->audit->record('media.deletion_started', 'media', $media->id, [], $actor->id);

            return $media;
        });
        $objects = $this->allObjects($media);
        try {
            $this->objects->delete($objects);
            DB::transaction(function () use ($media, $actor): void {
                $locked = Media::whereKey($media->id)->lockForUpdate()->firstOrFail();
                $this->audit->record('media.deleted', 'media', $locked->id, [], $actor->id);
                $locked->delete();
            });
        } catch (Throwable $error) {
            Media::whereKey($media->id)->update(['processing_status' => 'delete_failed']);
            throw $this->objects->sanitize($error);
        }
    }

    public function allObjects(Media $media): array
    {
        $objects = array_merge($media->variants_json['files'] ?? [], $media->retired_objects_json ?? [], [['disk' => $media->disk, 'key' => $media->storage_key]]);
        $unique = [];
        foreach ($objects as $object) {
            if ($this->objects->safeKey($object['key'])) {
                $unique[$object['disk'].'|'.$object['key']] = Arr::only($object, ['disk', 'key']);
            }
        }

        return array_values($unique);
    }

    private function store(array $processed, string $disk, bool $public, array &$written): array
    {
        $prefix = 'media/'.now()->format('Y/m').'/'.Str::uuid();
        $files = [];
        foreach ($processed['files'] as $file) {
            $key = $prefix.'/'.$file['width'].'.'.$file['format'];
            $written[] = ['disk' => $disk, 'key' => $key];
            $this->objects->write($disk, $key, $file['content'], $file['mime'], $public);
            $files[] = Arr::except($file, ['content']) + ['disk' => $disk, 'key' => $key];
        }

        return Arr::except($processed, ['files']) + ['files' => $files];
    }

    private function main(array $manifest): array
    {
        return collect($manifest['files'])->first(fn ($f) => $f['width'] === $manifest['width'] && $f['format'] === $manifest['fallback']);
    }

    private function lock(Media $record, int $version): Media
    {
        $media = Media::whereKey($record->id)->lockForUpdate()->firstOrFail();
        if ($media->lock_version !== $version) {
            throw new DomainConflictException('Media changed in another session. Reload before saving.');
        }
        if ($media->processing_status !== 'ready') {
            throw new DomainConflictException('This media is not ready for editing or association.');
        }

        return $media;
    }

    private function filename(UploadedFile $file): string
    {
        return mb_substr(preg_replace('/[\x00-\x1F\x7F<>]/u', '', basename(str_replace('\\', '/', $file->getClientOriginalName()))) ?? 'image', 0, 255);
    }
}
