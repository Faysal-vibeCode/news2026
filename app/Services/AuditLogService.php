<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Str;

/**
 * Writes structured security and editorial audit logs with recursive secret redaction.
 */
class AuditLogService
{
    /**
     * @var list<string>
     */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'token',
        'secret',
        'api_key',
        'credential',
        'verifier',
        'private_key',
        'authorization',
        'cookie',
        'app_key',
    ];

    /**
     * @param  array<string, mixed>  $changes
     */
    public function record(
        string $action,
        string $entityType,
        ?int $entityId = null,
        array $changes = [],
        ?int $actorId = null,
        string $actorType = 'user',
        ?string $correlationId = null,
        ?string $ipAddress = null
    ): AuditLog {
        return AuditLog::create([
            'actor_id' => $actorId,
            'actor_type' => $actorType,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'changes_summary_json' => $this->redactArray($changes),
            'correlation_id' => $correlationId ?? (string) Str::uuid(),
            'ip_address' => $ipAddress,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function redactArray(array $data): array
    {
        $sanitized = [];

        foreach ($data as $key => $value) {
            $lowerKey = strtolower((string) $key);
            if ($this->isSensitiveKey($lowerKey)) {
                $sanitized[$key] = '[REDACTED]';

                continue;
            }

            $sanitized[$key] = is_array($value) ? $this->redactArray($value) : $value;
        }

        return $sanitized;
    }

    private function isSensitiveKey(string $key): bool
    {
        foreach (self::SENSITIVE_KEYS as $needle) {
            if (str_contains($key, $needle)) {
                return true;
            }
        }

        return false;
    }
}
