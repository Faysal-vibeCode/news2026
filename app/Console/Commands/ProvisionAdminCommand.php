<?php

namespace App\Console\Commands;

use App\Enums\UserStatus;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogService;
use App\Support\InputSanitizer;
use App\Support\PasswordRules;
use Database\Seeders\FoundationReferenceSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Controlled Artisan command to provision an initial or explicit administrative user without default credentials.
 */
class ProvisionAdminCommand extends Command
{
    protected $signature = 'app:provision-admin
        {--name= : Full name of the administrator}
        {--email= : Unique email address}
        {--role=owner : Target system role key (default: owner)}
        {--password-stdin : Read password securely from STDIN instead of interactive prompt}';

    protected $description = 'Provision a single authorized administrative user without hardcoded credentials.';

    public function handle(AuditLogService $auditLogs): int
    {
        $name = InputSanitizer::trimNullable((string) ($this->option('name') ?: $this->ask('Administrator name')));
        $rawEmail = InputSanitizer::trimNullable((string) ($this->option('email') ?: $this->ask('Administrator email')));
        $email = $rawEmail !== null ? mb_strtolower($rawEmail) : null;
        $roleKey = strtolower(trim((string) ($this->option('role') ?? 'owner')));

        if ($this->option('password-stdin')) {
            $password = rtrim((string) stream_get_contents(STDIN), "\r\n");
            $passwordConfirmation = $password;
        } else {
            $password = (string) $this->secret('Administrator password (min 12 chars, mixed case & digit, max 72 bytes)');
            $passwordConfirmation = (string) $this->secret('Confirm administrator password');
        }

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'role' => $roleKey,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ], [
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', 'string', 'in:owner,admin,editor'],
            'password' => PasswordRules::adminPassword(confirmed: true),
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        if ($this->isWeakCommonEmailOrPassword((string) $email, $password)) {
            $this->error('Rejected: default or insecure email/password patterns are prohibited.');

            return self::FAILURE;
        }

        if (! Role::query()->where('key', $roleKey)->exists()) {
            $this->call(FoundationReferenceSeeder::class);
        }

        $role = Role::query()->where('key', $roleKey)->first();
        if ($role === null) {
            $this->error("Role [{$roleKey}] is not available in database.");

            return self::FAILURE;
        }

        if ($roleKey === 'owner' && User::query()->whereHas('roles', fn ($q) => $q->where('key', 'owner'))->exists()) {
            if (! $this->input->isInteractive() || ! $this->confirm('An owner account already exists. Create an additional owner account?', false)) {
                $this->error('Aborted: owner account already provisioned.');

                return self::FAILURE;
            }
        }

        $user = DB::transaction(function () use ($name, $email, $password, $role, $auditLogs): User {
            $created = new User([
                'name' => (string) $name,
                'email' => (string) $email,
                'password' => $password,
            ]);
            $created->forceFill([
                'status' => UserStatus::Active->value,
                'email_verified_at' => now()->utc(),
            ])->save();

            $created->roles()->attach($role->getKey(), ['created_at' => now()->utc()]);

            $auditLogs->record(
                action: 'auth.admin_provisioned',
                entityType: 'user',
                entityId: $created->getKey(),
                changes: [
                    'role' => $role->key,
                    'status' => UserStatus::Active->value,
                ],
                actorId: null,
                actorType: 'cli'
            );

            return $created;
        });

        $this->info("Provisioned administrative account ID {$user->getKey()} ({$user->email}) with role [{$role->key}].");

        return self::SUCCESS;
    }

    private function isWeakCommonEmailOrPassword(string $email, string $password): bool
    {
        if (strcasecmp($email, 'admin@example.com') === 0) {
            return true;
        }

        return in_array(strtolower($password), ['admin123', 'password', '12345678', '123456789', 'qwerty123'], true);
    }
}
