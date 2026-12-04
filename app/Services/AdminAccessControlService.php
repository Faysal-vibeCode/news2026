<?php

namespace App\Services;

use App\Enums\UserStatus;
use App\Exceptions\DomainConflictException;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Enforces privilege escalation guards, last-owner protection, and audited role/status changes.
 */
class AdminAccessControlService
{
    public function __construct(
        private readonly AuditLogService $auditLogs
    ) {}

    /**
     * Assign roles to a target account using explicit owner authorization and concurrency locks.
     *
     * @param  list<string>  $roleKeys
     *
     * @throws AuthorizationException
     */
    public function syncUserRoles(
        User $actor,
        User $target,
        array $roleKeys,
        ?string $correlationId = null,
        ?string $ipAddress = null
    ): User {
        if (! $actor->hasRole('owner') || ! $actor->hasPermission('settings.manage')) {
            $this->auditLogs->record(
                action: 'auth.role_change_denied',
                entityType: 'user',
                entityId: $target->getKey(),
                changes: ['attempted_roles' => $roleKeys],
                actorId: $actor->getKey(),
                actorType: 'user',
                correlationId: $correlationId,
                ipAddress: $ipAddress
            );

            throw new AuthorizationException('Only an active owner with settings management permission can modify roles.');
        }

        $uniqueKeys = array_values(array_unique(array_map(
            static fn (string $key): string => strtolower(trim($key)),
            $roleKeys
        )));

        $roles = Role::query()->whereIn('key', $uniqueKeys)->get();
        if ($roles->count() !== count($uniqueKeys)) {
            throw new InvalidArgumentException('One or more requested role keys do not exist.');
        }

        return DB::transaction(function () use ($actor, $target, $roles, $uniqueKeys, $correlationId, $ipAddress): User {
            $lockedTarget = User::query()->whereKey($target->getKey())->lockForUpdate()->firstOrFail();
            $wasOwner = $lockedTarget->hasRole('owner') && $lockedTarget->isActive();
            $remainsOwner = in_array('owner', $uniqueKeys, true);

            if ($wasOwner && ! $remainsOwner) {
                $this->ensureAnotherActiveOwnerExists($lockedTarget->getKey());
            }

            $previousRoles = $lockedTarget->roles()->pluck('roles.key')->all();
            $now = now()->utc();
            $syncPayload = [];
            foreach ($roles as $role) {
                $syncPayload[$role->getKey()] = ['created_at' => $now];
            }

            $lockedTarget->roles()->sync($syncPayload);

            $this->auditLogs->record(
                action: 'auth.roles_synced',
                entityType: 'user',
                entityId: $lockedTarget->getKey(),
                changes: [
                    'before' => $previousRoles,
                    'after' => $uniqueKeys,
                ],
                actorId: $actor->getKey(),
                actorType: 'user',
                correlationId: $correlationId,
                ipAddress: $ipAddress
            );

            return $lockedTarget->fresh(['roles']) ?? $lockedTarget;
        });
    }

    /**
     * Update account eligibility status while blocking deactivation of the final active owner.
     *
     * @throws AuthorizationException
     */
    public function updateUserStatus(
        User $actor,
        User $target,
        UserStatus $newStatus,
        ?string $correlationId = null,
        ?string $ipAddress = null
    ): User {
        if (! $actor->hasRole('owner') || ! $actor->hasPermission('settings.manage')) {
            $this->auditLogs->record(
                action: 'auth.status_change_denied',
                entityType: 'user',
                entityId: $target->getKey(),
                changes: ['attempted_status' => $newStatus->value],
                actorId: $actor->getKey(),
                actorType: 'user',
                correlationId: $correlationId,
                ipAddress: $ipAddress
            );

            throw new AuthorizationException('Only an active owner with settings management permission can alter account status.');
        }

        return DB::transaction(function () use ($actor, $target, $newStatus, $correlationId, $ipAddress): User {
            $lockedTarget = User::query()->whereKey($target->getKey())->lockForUpdate()->firstOrFail();
            $previousStatus = (string) $lockedTarget->status;

            if ($lockedTarget->hasRole('owner')
                && $lockedTarget->isActive()
                && $newStatus !== UserStatus::Active) {
                $this->ensureAnotherActiveOwnerExists($lockedTarget->getKey());
            }

            $lockedTarget->forceFill(['status' => $newStatus->value])->save();

            $this->auditLogs->record(
                action: 'auth.status_updated',
                entityType: 'user',
                entityId: $lockedTarget->getKey(),
                changes: [
                    'before' => $previousStatus,
                    'after' => $newStatus->value,
                ],
                actorId: $actor->getKey(),
                actorType: 'user',
                correlationId: $correlationId,
                ipAddress: $ipAddress
            );

            return $lockedTarget->fresh() ?? $lockedTarget;
        });
    }

    private function ensureAnotherActiveOwnerExists(int $excludingUserId): void
    {
        $remainingOwners = User::query()
            ->whereKeyNot($excludingUserId)
            ->where('status', UserStatus::Active->value)
            ->whereHas('roles', static function ($query): void {
                $query->where('roles.key', 'owner');
            })
            ->lockForUpdate()
            ->count();

        if ($remainingOwners < 1) {
            throw new DomainConflictException('Cannot disable or demote the final active owner account.');
        }
    }
}
