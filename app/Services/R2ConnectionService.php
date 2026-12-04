<?php

namespace App\Services;

use App\Exceptions\MediaStorageException;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class R2ConnectionService
{
    public function __construct(private readonly MediaObjectStorage $objects, private readonly SiteConfigurationService $settings) {}

    public function status(): array
    {
        $private = $this->objects->configuration();
        $public = $this->objects->configuration(true);
        $last = $this->settings->getOperationalSetting('storage.r2.verification');
        $status = $private['status'] !== 'NOT VERIFIED' ? $private['status'] : $public['status'];
        if ($status === 'NOT VERIFIED' && is_array($last) && ($last['fingerprint'] ?? '') === $this->fingerprint()) {
            $status = $last['status'];
        }

        return ['status' => $status, 'private' => $private, 'public' => $public, 'last' => is_array($last) ? Arr::except($last, ['fingerprint']) : null];
    }

    public function verify(): array
    {
        if (! config('media.verification_enabled') || $this->objects->localTest()) {
            throw new MediaStorageException('LIVE VERIFICATION NOT ENABLED');
        }
        $private = $this->objects->assertConfigured();
        $public = $this->objects->assertConfigured(true);
        $result = ['status' => 'CONNECTION FAILED', 'checked_at' => now()->toAtomString(), 'operations' => [], 'fingerprint' => $this->fingerprint()];
        $written = [];
        try {
            foreach ([$private, $public] as $disk) {
                $key = 'connection-tests/'.Str::uuid().'/probe.txt';
                $body = 'R2 connection verification '.Str::uuid();
                $written[] = ['disk' => $disk, 'key' => $key];
                $this->objects->write($disk, $key, $body, 'text/plain', $disk === $public);
                $result['operations'][] = ['disk' => $disk, 'operation' => 'upload, metadata size, retrieval SHA256', 'status' => 'PASS'];
                $this->objects->delete([['disk' => $disk, 'key' => $key]]);
                $result['operations'][] = ['disk' => $disk, 'operation' => 'delete and confirm absence', 'status' => 'PASS'];
            }
            $result['status'] = 'CONNECTED — VERIFIED';
        } catch (\Throwable $error) {
            $result['status'] = $this->objects->sanitize($error)->category;
            $this->objects->compensate($written, 'connection-test');
        }
        $this->settings->upsertSetting('storage.r2.verification', $result, ['group' => 'media', 'value_type' => 'json', 'is_public' => false]);

        return Arr::except($result, ['fingerprint']);
    }

    private function fingerprint(): string
    {
        return hash('sha256', json_encode([config('filesystems.disks.r2'), config('filesystems.disks.r2_public'), config('media.private_bucket_confirmed')], JSON_THROW_ON_ERROR));
    }
}
