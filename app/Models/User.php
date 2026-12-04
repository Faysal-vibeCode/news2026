<?php

namespace App\Models;

use App\Enums\UserStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Administrative and editorial user account.
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)->withPivot('created_at');
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class, 'author_id');
    }

    public function mediaUploads(): HasMany
    {
        return $this->hasMany(Media::class, 'uploaded_by');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'actor_id');
    }

    public function isActive(): bool
    {
        return ($this->status ?? UserStatus::Active->value) === UserStatus::Active->value;
    }

    public function hasRole(string $roleKey): bool
    {
        if (! $this->exists) {
            return false;
        }

        return $this->roles()->where('roles.key', $roleKey)->exists();
    }

    /**
     * Load live permission keys from DB pivots so revocations apply immediately.
     *
     * @return list<string>
     */
    public function permissionKeys(): array
    {
        if (! $this->exists || ! $this->isActive()) {
            return [];
        }

        return Permission::query()
            ->join('permission_role', 'permissions.id', '=', 'permission_role.permission_id')
            ->join('role_user', 'permission_role.role_id', '=', 'role_user.role_id')
            ->where('role_user.user_id', $this->getKey())
            ->distinct()
            ->orderBy('permissions.key')
            ->pluck('permissions.key')
            ->values()
            ->all();
    }

    public function hasPermission(string $permissionKey): bool
    {
        if (! $this->exists || ! $this->isActive()) {
            return false;
        }

        return Permission::query()
            ->join('permission_role', 'permissions.id', '=', 'permission_role.permission_id')
            ->join('role_user', 'permission_role.role_id', '=', 'role_user.role_id')
            ->where('role_user.user_id', $this->getKey())
            ->where('permissions.key', $permissionKey)
            ->exists();
    }

    /**
     * @param  list<string>  $permissionKeys
     */
    public function hasAnyPermission(array $permissionKeys): bool
    {
        if (! $this->exists || ! $this->isActive() || $permissionKeys === []) {
            return false;
        }

        return Permission::query()
            ->join('permission_role', 'permissions.id', '=', 'permission_role.permission_id')
            ->join('role_user', 'permission_role.role_id', '=', 'role_user.role_id')
            ->where('role_user.user_id', $this->getKey())
            ->whereIn('permissions.key', $permissionKeys)
            ->exists();
    }

    public function canAccessAdmin(): bool
    {
        return $this->isActive() && $this->permissionKeys() !== [];
    }
}
