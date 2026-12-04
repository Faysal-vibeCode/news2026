<?php

namespace App\Services;

use App\Exceptions\MediaStorageException;
use Aws\Exception\AwsException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class MediaObjectStorage
{
    public function localTest(): bool
    {
        return app()->environment(['testing', 'local']) && config('media.allow_local_test_storage') === true;
    }

    public function configuration(bool $public = false): array
    {
        $disk = $public ? config('media.public_disk') : config('media.private_disk');
        $config = config('filesystems.disks.'.$disk, []);
        if ($this->localTest() && ($config['driver'] ?? '') === 'local') {
            return ['status' => 'LOCAL TEST ONLY', 'disk' => $disk, 'bucket' => null, 'domain' => null];
        }
        foreach (['key', 'secret', 'bucket', 'endpoint'] as $field) {
            if (empty($config[$field]) || ! is_string($config[$field])) {
                return ['status' => 'NOT CONFIGURED', 'disk' => $disk];
            }
        }
        if (($config['driver'] ?? null) !== 'r2') {
            return ['status' => 'INVALID STORAGE DRIVER', 'disk' => $disk];
        }
        $endpoint = parse_url($config['endpoint']);
        if (! is_array($endpoint) || ($endpoint['scheme'] ?? '') !== 'https' || isset($endpoint['user']) || isset($endpoint['pass']) || isset($endpoint['query']) || isset($endpoint['fragment']) || isset($endpoint['port'])
            || ! preg_match('/^[a-f0-9]{32}(?:\.(?:eu|fedramp))?\.r2\.cloudflarestorage\.com$/i', $endpoint['host'] ?? '')
            || ! empty($endpoint['path']) && $endpoint['path'] !== '/') {
            return ['status' => 'INVALID ENDPOINT', 'disk' => $disk];
        }
        if (! config('media.private_bucket_confirmed')) {
            return ['status' => 'PRIVATE BUCKET NOT CONFIRMED', 'disk' => $disk];
        }
        if ($public) {
            $url = parse_url((string) ($config['url'] ?? ''));
            if (($config['bucket'] ?? '') === config('filesystems.disks.r2.bucket') || ! is_array($url) || ($url['scheme'] ?? '') !== 'https'
                || empty($url['host']) || str_ends_with($url['host'], '.r2.dev') || isset($url['user']) || isset($url['query']) || isset($url['fragment'])) {
                return ['status' => 'PUBLIC DELIVERY NOT CONFIGURED', 'disk' => $disk];
            }
        }

        return ['status' => 'NOT VERIFIED', 'disk' => $disk, 'bucket' => $config['bucket'], 'domain' => $public ? ($config['url'] ?? null) : null];
    }

    public function assertConfigured(bool $public = false): string
    {
        $status = $this->configuration($public);
        if (! in_array($status['status'], ['NOT VERIFIED', 'LOCAL TEST ONLY'], true)) {
            throw new MediaStorageException($status['status']);
        }

        return $status['disk'];
    }

    public function safeKey(string $key): bool
    {
        return (bool) preg_match('#^(?:media|connection-tests)/[a-zA-Z0-9/_\-]+\.(?:jpg|png|webp|avif|txt)$#D', $key) && ! str_contains($key, '..') && ! str_contains($key, '//');
    }

    public function write(string $disk, string $key, string $bytes, string $mime, bool $public): void
    {
        if (! $this->safeKey($key) || ! in_array($disk, [config('media.private_disk'), config('media.public_disk')], true)) {
            throw new MediaStorageException('UNSAFE OBJECT REFERENCE');
        }
        try {
            $filesystem = Storage::disk($disk);
            if (! $filesystem->put($key, $bytes, ['ContentType' => $mime, 'CacheControl' => $public ? 'public, max-age=31536000, immutable' : 'private, no-store'])) {
                throw new MediaStorageException;
            }
            if ($filesystem->size($key) !== strlen($bytes) || ! hash_equals(hash('sha256', $bytes), hash('sha256', $filesystem->get($key)))) {
                throw new MediaStorageException('OBJECT VERIFICATION FAILED');
            }
        } catch (Throwable $exception) {
            throw $this->sanitize($exception);
        }
    }

    public function delete(array $objects): void
    {
        foreach ($objects as $object) {
            if (! $this->safeKey($object['key']) || ! in_array($object['disk'], [config('media.private_disk'), config('media.public_disk')], true)) {
                throw new MediaStorageException('UNSAFE OBJECT REFERENCE');
            }
            try {
                $disk = Storage::disk($object['disk']);
                if (! $disk->delete($object['key']) || $disk->exists($object['key'])) {
                    throw new MediaStorageException('DELETE FAILED');
                }
            } catch (Throwable $exception) {
                throw $this->sanitize($exception);
            }
        }
    }

    public function compensate(array $objects, string $operation): void
    {
        if ($objects === []) {
            return;
        }
        try {
            $this->delete($objects);
        } catch (Throwable) {
            $directory = storage_path('app/private/media-recovery');
            if (! is_dir($directory) && ! @mkdir($directory, 0700, true) && ! is_dir($directory)) {
                throw new MediaStorageException('RECOVERY JOURNAL UNAVAILABLE');
            }
            $path = $directory.'/'.Str::uuid().'.json';
            if (@file_put_contents($path, json_encode(['operation' => $operation, 'objects' => $objects, 'created_at' => now()->toAtomString(), 'status' => 'cleanup_required'], JSON_THROW_ON_ERROR), LOCK_EX) === false) {
                throw new MediaStorageException('RECOVERY JOURNAL UNAVAILABLE');
            }
            @chmod($path, 0600);
        }
    }

    public function pendingRecovery(): array
    {
        $reports = [];
        foreach (array_slice(glob(storage_path('app/private/media-recovery/*.json')) ?: [], 0, 20) as $file) {
            $report = json_decode((string) file_get_contents($file), true);
            if (is_array($report) && ($report['status'] ?? '') === 'cleanup_required') {
                $reports[] = ['report' => basename($file), 'objects' => count($report['objects'] ?? [])];
            }
        }

        return $reports;
    }

    public function sanitize(Throwable $error): MediaStorageException
    {
        if ($error instanceof MediaStorageException) {
            return $error;
        }
        $previous = $error;
        do {
            if ($previous instanceof AwsException && in_array($previous->getStatusCode(), [401, 403], true)) {
                return new MediaStorageException('ACCESS DENIED');
            }
            $previous = $previous->getPrevious();
        } while ($previous);

        return new MediaStorageException;
    }
}
