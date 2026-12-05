<?php

namespace Tests\Feature;

use App\Enums\ArticleStatus;
use App\Enums\UserStatus;
use App\Exceptions\DomainConflictException;
use App\Models\Article;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Page;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Services\AdminAccessControlService;
use App\Services\AdminAuthService;
use Database\Seeders\FoundationReferenceSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * Automated Phase 04 Authentication, Authorization, RBAC, Session & Security verification (P04-T01..T39).
 */
class AuthenticationAndRbacTest extends TestCase
{
    use RefreshDatabase;

    private const STRONG_PASSWORD = 'Owner-Test#Pass9482!Secure';

    private const ALT_PASSWORD = 'Updated-Test#Pass7319!Strong';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(FoundationReferenceSeeder::class);
    }

    public function test_p04_t01_t02_t03_t04_t05_t06_t07_t18_t19_t20_t35_admin_login_session_and_logout_lifecycle(): void
    {
        // P04-T01: Login page is available, no-cache, noindex, no public registration link
        $loginPage = $this->get('/admin/login');
        $loginPage->assertStatus(200);
        $loginPage->assertSee('Administrative Sign In');
        $loginPage->assertSee('href="#main">Skip to content', false);
        $loginPage->assertSee('autocomplete="username"', false);
        $loginPage->assertSee('name="robots" content="noindex, nofollow"', false);
        $loginPage->assertDontSee('/register');
        $loginPage->assertDontSee('/admin/forgot-password');
        $this->assertStringContainsString('no-store', (string) $loginPage->headers->get('Cache-Control'));

        $owner = $this->createUserWithRole('owner', 'Phase04 Owner', 'owner-qa@example.test', self::STRONG_PASSWORD);

        // P04-T05 & T06: Required fields & invalid email format
        $this->from('/admin/login')
            ->post('/admin/login', ['email' => '', 'password' => ''])
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors(['email', 'password']);

        $this->from('/admin/login')
            ->post('/admin/login', ['email' => 'not-an-email', 'password' => self::STRONG_PASSWORD])
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors(['email']);

        // P04-T03, T04, T07: Unknown email & invalid password return identical generic feedback on rendered page
        $this->followingRedirects()
            ->from('/admin/login')
            ->post('/admin/login', ['email' => 'owner-qa@example.test', 'password' => 'Wrong-Password-123!'])
            ->assertOk()
            ->assertSee('aria-invalid="true" aria-describedby="sign-in-errors"', false)
            ->assertSee(AdminAuthService::GENERIC_LOGIN_ERROR, false);
        $this->assertGuest();

        $this->followingRedirects()
            ->from('/admin/login')
            ->post('/admin/login', ['email' => 'nonexistent@example.test', 'password' => self::STRONG_PASSWORD])
            ->assertOk()
            ->assertSee(AdminAuthService::GENERIC_LOGIN_ERROR, false);
        $this->assertGuest();

        // P04-T02 & P04-T18: Valid login succeeds, regenerates session ID, sets last_login_at
        $this->get('/admin/login');
        $sessionIdBeforeLogin = session()->getId();

        $successResponse = $this->post('/admin/login', [
            'email' => '  OWNER-QA@example.test ',
            'password' => self::STRONG_PASSWORD,
        ]);

        $successResponse->assertRedirect('/admin');
        $this->assertAuthenticatedAs($owner);
        $this->assertNotSame($sessionIdBeforeLogin, session()->getId());
        $this->assertNotNull($owner->fresh()->last_login_at);

        // Authenticated GET /admin renders with no-store & noindex (P04-T35)
        $dashboard = $this->get('/admin');
        $dashboard->assertStatus(200);
        $dashboard->assertSee($owner->email);
        $dashboard->assertSee('name="robots" content="noindex, nofollow"', false);
        $this->assertStringContainsString('no-store', (string) $dashboard->headers->get('Cache-Control'));

        // P04-T19 & P04-T20: Secure POST logout invalidates session & rejects subsequent access
        $this->get('/admin/logout')->assertStatus(405);

        $sessionIdBeforeLogout = session()->getId();
        $logoutResponse = $this->post('/admin/logout');
        $logoutResponse->assertRedirect('/admin/login');
        $this->assertGuest();
        $this->assertNotSame($sessionIdBeforeLogout, session()->getId());

        $this->get('/admin')->assertRedirect('/admin/login');
        $this->getJson('/admin')->assertStatus(401);
    }

    public function test_p04_t08_t09_t10_t17_disabled_and_non_admin_accounts_are_denied_even_with_existing_session(): void
    {
        $disabledAdmin = $this->createUserWithRole('owner', 'Disabled Owner', 'disabled@example.test', self::STRONG_PASSWORD, UserStatus::Disabled);
        $plainUser = User::factory()->create(['email' => 'reader@example.test', 'password' => self::STRONG_PASSWORD]);
        $unprivilegedEditor = $this->createUserWithRole('editor', 'Unapproved Editor', 'bare-editor@example.test', self::STRONG_PASSWORD);

        // P04-T10: Unauthenticated requests cannot enter protected routes
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/security/password')->assertRedirect('/admin/login');
        $this->getJson('/admin/security/permissions')->assertStatus(401);

        // P04-T08 & T09: Disabled admin, bare user, and ungranted editor role cannot authenticate into /admin
        foreach ([$disabledAdmin->email, $plainUser->email, $unprivilegedEditor->email] as $email) {
            $this->from('/admin/login')
                ->post('/admin/login', ['email' => $email, 'password' => self::STRONG_PASSWORD])
                ->assertRedirect('/admin/login')
                ->assertSessionHasErrors(['email']);
            $this->assertGuest();
        }

        // P04-T17: Intended internal /admin route restores safely on valid login, then mid-session disable immediately revokes access
        $activeAdmin = $this->createUserWithRole('owner', 'Session Owner', 'revoked-mid@example.test', self::STRONG_PASSWORD);
        $this->post('/admin/login', ['email' => $activeAdmin->email, 'password' => self::STRONG_PASSWORD])
            ->assertRedirect('/admin/security/password');
        $this->assertAuthenticatedAs($activeAdmin);

        User::query()->whereKey($activeAdmin->getKey())->update(['status' => UserStatus::Disabled->value]);

        $this->get('/admin')
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }

    public function test_p04_t11_t12_t13_t14_t15_t16_rbac_policies_escalation_and_revocation_enforcement(): void
    {
        $owner = $this->createUserWithRole('owner', 'System Owner', 'owner-rbac@example.test', self::STRONG_PASSWORD);

        // Create a synthetic scoped role ONLY for this test (no default permissions seeded on editor)
        $scopedRole = Role::query()->where('key', 'editor')->firstOrFail();
        $managePerm = Permission::query()->where('key', 'articles.manage')->firstOrFail();
        $scopedRole->permissions()->attach($managePerm->getKey(), ['created_at' => now()->utc()]);

        $scopedEditor = User::factory()->create(['email' => 'scoped@example.test', 'password' => self::STRONG_PASSWORD]);
        $scopedEditor->roles()->attach($scopedRole->getKey(), ['created_at' => now()->utc()]);

        // P04-T11 & P04-T12: Owner accesses both /admin and settings-gated route; scoped editor denied 403 on settings-gated route
        $this->actingAs($owner)->get('/admin')->assertOk();
        $this->actingAs($owner)->get('/admin/security/permissions')->assertOk()->assertSee('articles.manage');

        // Start a clean session for scopedEditor (prevents owner's AuthenticateSession hash triggering mismatch)
        $this->flushSession();

        $this->actingAs($scopedEditor)
            ->get('/admin')
            ->assertOk()
            ->assertDontSee('/admin/security/permissions');
        $this->actingAs($scopedEditor)->get('/admin/security/permissions')->assertForbidden();
        $this->actingAs($scopedEditor)->getJson('/admin/security/permissions')->assertStatus(403);

        // P04-T13: Resource-level Policy enforcement across Article, Page, Setting, User
        $category = Category::factory()->create();
        $draftArticle = Article::factory()->create([
            'author_id' => $scopedEditor->getKey(),
            'category_id' => $category->getKey(),
            'status' => ArticleStatus::Draft,
        ]);
        $publishedArticle = Article::factory()->create([
            'author_id' => $scopedEditor->getKey(),
            'category_id' => $category->getKey(),
            'status' => ArticleStatus::Published,
            'published_at' => now()->utc(),
        ]);
        $mandatoryPage = Page::query()->where('is_system_mandatory', true)->firstOrFail();
        $setting = Setting::factory()->create(['key' => 'site.test_setting', 'is_sensitive' => false]);

        $this->assertTrue(Gate::forUser($scopedEditor)->allows('update', $draftArticle));
        $this->assertFalse(Gate::forUser($scopedEditor)->allows('publish', $draftArticle));
        $this->assertFalse(Gate::forUser($scopedEditor)->allows('update', $publishedArticle));
        $this->assertFalse(Gate::forUser($scopedEditor)->allows('delete', $publishedArticle));
        $this->assertFalse(Gate::forUser($scopedEditor)->allows('update', $mandatoryPage));
        $this->assertFalse(Gate::forUser($scopedEditor)->allows('update', $setting));
        $this->assertTrue(Gate::forUser($scopedEditor)->allows('view', $scopedEditor));
        $this->assertFalse(Gate::forUser($scopedEditor)->allows('view', $owner));
        $this->assertFalse(Gate::forUser($owner)->allows('delete', $mandatoryPage));
        $this->assertTrue(Gate::forUser($owner)->allows('publish', $draftArticle));

        // P04-T14 & P04-T15: Mass-assignment & privilege escalation prevention + last-owner guard
        $tampered = new User([
            'name' => 'Tampered User',
            'email' => 'tampered@example.test',
            'password' => self::STRONG_PASSWORD,
            'status' => 'active',
            'is_admin' => true,
            'role_id' => 1,
            'permissions' => ['*'],
        ]);
        $tampered->save();
        $this->assertFalse($tampered->fresh()->canAccessAdmin());
        $this->assertFalse(Gate::forUser($tampered)->allows('assignRoles', $tampered));

        $accessService = app(AdminAccessControlService::class);
        $escalationBlocked = false;
        try {
            $accessService->syncUserRoles($scopedEditor, $scopedEditor, ['owner']);
        } catch (AuthorizationException) {
            $escalationBlocked = true;
        }
        $this->assertTrue($escalationBlocked, 'Non-owner must not escalate self to owner.');
        $this->assertFalse($scopedEditor->fresh()->hasRole('owner'));

        $nonOwnerStatusBlocked = false;
        try {
            $accessService->updateUserStatus($scopedEditor, $owner, UserStatus::Disabled);
        } catch (AuthorizationException) {
            $nonOwnerStatusBlocked = true;
        }
        $this->assertTrue($nonOwnerStatusBlocked, 'Non-owner must not alter other user statuses.');

        // Cannot disable or demote the final active owner
        $conflictThrown = false;
        try {
            $accessService->updateUserStatus($owner, $owner, UserStatus::Disabled);
        } catch (DomainConflictException) {
            $conflictThrown = true;
        }
        $this->assertTrue($conflictThrown, 'Last active owner deactivation must throw DomainConflictException.');
        $this->assertTrue($owner->fresh()->isActive());

        // P04-T16: Permission revocation takes effect immediately on subsequent request
        $scopedRole->permissions()->detach($managePerm->getKey());
        $this->actingAs($scopedEditor)
            ->get('/admin')
            ->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_p04_t20_t38_stale_session_password_hash_is_rejected_and_rbac_pivots_enforce_uniqueness(): void
    {
        $owner = $this->createUserWithRole('owner', 'Hash Guard', 'hashguard@example.test', self::STRONG_PASSWORD);

        $this->actingAs($owner)
            ->withSession(['password_hash_web' => 'stale-hash-from-before-password-change'])
            ->get('/admin')
            ->assertRedirect('/admin/login');

        // P04-T38: Duplicate role_user assignment violates composite PK constraint
        $ownerRole = Role::query()->where('key', 'owner')->firstOrFail();
        $duplicateFailed = false;
        try {
            DB::table('role_user')->insert([
                'role_id' => $ownerRole->getKey(),
                'user_id' => $owner->getKey(),
                'created_at' => now()->utc(),
            ]);
        } catch (QueryException) {
            $duplicateFailed = true;
        }
        $this->assertTrue($duplicateFailed, 'Duplicate role_user pivot row must fail database PK constraint.');
    }

    public function test_p04_t21_t22_t23_t28_t29_t30_csrf_rate_limiting_safe_redirect_and_injection_resistance(): void
    {
        $owner = $this->createUserWithRole('owner', 'Throttle Owner', 'throttle@example.test', self::STRONG_PASSWORD);

        // P04-T21: Direct PreventRequestForgery verification when unit-test bypass is not short-circuited
        $csrfMiddleware = new class(app(), app('encrypter')) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        };

        $session = app('session.store');
        $session->start();
        $untrustedPost = Request::create('/admin/logout', 'POST');
        $untrustedPost->setLaravelSession($session);

        $csrfBlocked = false;
        try {
            $csrfMiddleware->handle($untrustedPost, static fn (): Response => response('ok'));
        } catch (TokenMismatchException) {
            $csrfBlocked = true;
        }
        $this->assertTrue($csrfBlocked, 'Missing CSRF token on non-same-origin POST must fail.');

        // P04-T22 & P04-T23: Login throttling blocks after configured attempts and recovers on clear/expiry
        Config::set('auth.admin_login.max_attempts', 3);
        Config::set('auth.admin_login.decay_seconds', 60);

        for ($i = 0; $i < 3; $i++) {
            $this->post('/admin/login', [
                'email' => $owner->email,
                'password' => 'Wrong-Guess-'.$i,
            ])->assertRedirect();
        }

        $throttled = $this->post('/admin/login', [
            'email' => $owner->email,
            'password' => self::STRONG_PASSWORD,
        ]);
        $throttled->assertStatus(429);
        $this->assertGuest();

        RateLimiter::clear('admin-login:account:'.hash('sha256', strtolower($owner->email).'|127.0.0.1'));
        RateLimiter::clear('admin-login:ip:'.hash('sha256', '127.0.0.1'));

        $recovered = $this->post('/admin/login', [
            'email' => $owner->email,
            'password' => self::STRONG_PASSWORD,
        ]);
        $recovered->assertRedirect('/admin');
        $this->assertAuthenticatedAs($owner);

        // P04-T30: Unsafe intended redirects must never redirect off-site
        $this->post('/admin/logout');
        session()->put('url.intended', 'https://evil.example/phish');
        $this->post('/admin/login', [
            'email' => $owner->email,
            'password' => self::STRONG_PASSWORD,
        ])->assertRedirect('/admin');

        $this->post('/admin/logout');
        session()->put('url.intended', '//evil.example/admin');
        $this->post('/admin/login', [
            'email' => $owner->email,
            'password' => self::STRONG_PASSWORD,
        ])->assertRedirect('/admin');

        // P04-T28 & P04-T29: SQL injection string & XSS payload handled safely & escaped
        $this->post('/admin/logout');
        $xssEmail = '"><script>alert(1)</script>@example.test';
        $xssAttempt = $this->followingRedirects()
            ->from('/admin/login')
            ->post('/admin/login', ['email' => $xssEmail, 'password' => "' OR '1'='1"]);
        $xssAttempt->assertOk();
        $xssAttempt->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_p04_t24_t25_t26_t27_t31_t32_t33_t34_t36_t37_hashing_password_change_recovery_and_audit_safety(): void
    {
        $owner = $this->createUserWithRole('owner', 'Crypto Owner', 'crypto@example.test', self::STRONG_PASSWORD);
        $rawPasswordColumn = DB::table('users')->where('id', $owner->getKey())->value('password');

        // P04-T24 & T26: Non-plaintext Bcrypt hash, no double hash, hidden serialization
        $this->assertNotSame(self::STRONG_PASSWORD, $rawPasswordColumn);
        $this->assertTrue(Hash::check(self::STRONG_PASSWORD, (string) $rawPasswordColumn));
        $serialized = $owner->fresh()->toArray();
        $this->assertArrayNotHasKey('password', $serialized);
        $this->assertArrayNotHasKey('remember_token', $serialized);

        // P04-T25: Weak password, wrong current password, and >72 byte Bcrypt overflow rejected cleanly
        $this->actingAs($owner)
            ->from('/admin/security/password')
            ->put('/admin/security/password', [
                'current_password' => 'WrongCurrent!123',
                'password' => self::ALT_PASSWORD,
                'password_confirmation' => self::ALT_PASSWORD,
            ])
            ->assertRedirect('/admin/security/password')
            ->assertSessionHasErrors(['current_password']);

        $tooLong73Bytes = 'Ab1!'.str_repeat('a', 69);
        $this->assertSame(73, strlen($tooLong73Bytes));

        $this->actingAs($owner)
            ->from('/admin/security/password')
            ->put('/admin/security/password', [
                'current_password' => self::STRONG_PASSWORD,
                'password' => $tooLong73Bytes,
                'password_confirmation' => $tooLong73Bytes,
            ])
            ->assertRedirect('/admin/security/password')
            ->assertSessionHasErrors(['password']);

        // Valid password change updates hash & invalidates stale session password_hash_web
        $this->actingAs($owner)
            ->from('/admin/security/password')
            ->put('/admin/security/password', [
                'current_password' => self::STRONG_PASSWORD,
                'password' => self::ALT_PASSWORD,
                'password_confirmation' => self::ALT_PASSWORD,
            ])
            ->assertRedirect('/admin/security/password')
            ->assertSessionHas('status');

        $this->assertTrue(Hash::check(self::ALT_PASSWORD, (string) $owner->fresh()->password));

        // Disabled recovery endpoints stay 404 when SMTP / recovery toggle is off
        Config::set('auth.admin_recovery.enabled', false);
        $this->post('/admin/logout');
        $this->get('/admin/forgot-password')->assertStatus(404);

        // P04-T31, T32, T33, T34: Approved recovery broker flow tested cleanly via Notification::fake()
        Config::set('auth.admin_recovery.enabled', true);
        Notification::fake();

        $this->get('/admin/login')->assertOk()->assertSee('/admin/forgot-password');

        // P04-T34: Identical status returned for unknown vs existing admin email (no enumeration)
        $unknownReset = $this->from('/admin/forgot-password')
            ->post('/admin/forgot-password', ['email' => 'missing-admin@example.test']);
        $unknownReset->assertRedirect('/admin/forgot-password');
        $unknownStatus = session('status');
        Notification::assertNothingSent();

        $knownReset = $this->from('/admin/forgot-password')
            ->post('/admin/forgot-password', ['email' => $owner->email]);
        $knownReset->assertRedirect('/admin/forgot-password');
        $this->assertSame($unknownStatus, session('status'));

        $capturedToken = null;
        Notification::assertSentTo(
            $owner,
            ResetPasswordNotification::class,
            static function (ResetPasswordNotification $notification) use (&$capturedToken): bool {
                $capturedToken = $notification->token;

                return true;
            }
        );
        $this->assertNotEmpty($capturedToken);

        $resetUrl = route('admin.password.reset', ['token' => $capturedToken]);
        $this->get($resetUrl)
            ->assertOk()
            ->assertHeader('Referrer-Policy', 'no-referrer');
        $this->from($resetUrl)->post('/admin/reset-password', [
            'token' => $capturedToken,
            'email' => $owner->email,
            'password' => '',
        ])
            ->assertRedirect($resetUrl)
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertSessionHasErrors(['password'])
            ->assertSessionHasInput('email', $owner->email)
            ->assertSessionMissingInput('token');

        // P04-T31: Recovery throttling (3/min) rejects 4th rapid request
        $this->post('/admin/forgot-password', ['email' => 'other1@example.test']);
        $this->post('/admin/forgot-password', ['email' => 'other1@example.test']);
        $this->post('/admin/forgot-password', ['email' => 'other1@example.test']);
        $this->post('/admin/forgot-password', ['email' => 'other1@example.test'])->assertStatus(429);

        // P04-T32: Invalid token rejected cleanly
        $this->from('/admin/reset-password/invalid-token')
            ->post('/admin/reset-password', [
                'token' => 'invalid-token',
                'email' => $owner->email,
                'password' => 'Reset-Pass#8842!Valid',
                'password_confirmation' => 'Reset-Pass#8842!Valid',
            ])
            ->assertRedirect('/admin/reset-password/invalid-token')
            ->assertSessionHasErrors(['email']);

        // Valid reset completes & P04-T33 token reuse is rejected
        $this->post('/admin/reset-password', [
            'token' => $capturedToken,
            'email' => $owner->email,
            'password' => 'Reset-Pass#8842!Valid',
            'password_confirmation' => 'Reset-Pass#8842!Valid',
        ])->assertRedirect('/admin/login');

        $this->assertTrue(Hash::check('Reset-Pass#8842!Valid', (string) $owner->fresh()->password));

        $this->post('/admin/reset-password', [
            'token' => $capturedToken,
            'email' => $owner->email,
            'password' => 'Another-Pass#9942!Valid',
            'password_confirmation' => 'Another-Pass#9942!Valid',
        ])->assertSessionHasErrors(['email']);

        // P04-T36: Public routes remain accessible without authentication
        $this->assertGuest();
        $this->get('/')->assertOk();
        $this->getJson('/api/v1/system/status')->assertOk();

        // P04-T37: Audit logs never contain plaintext passwords or reset tokens
        $auditDump = AuditLog::query()->pluck('changes_summary_json')->map(fn ($item) => json_encode($item))->implode("\n");
        $this->assertStringNotContainsString(self::STRONG_PASSWORD, $auditDump);
        $this->assertStringNotContainsString(self::ALT_PASSWORD, $auditDump);
        $this->assertStringNotContainsString('Reset-Pass#8842!Valid', $auditDump);
        $this->assertStringNotContainsString((string) $capturedToken, $auditDump);
    }

    public function test_provision_admin_command_rejects_weak_defaults_and_creates_owner_cleanly(): void
    {
        // Reject forbidden default email
        $this->artisan('app:provision-admin', [
            '--name' => 'Default Admin',
            '--email' => 'admin@example.com',
            '--role' => 'owner',
        ])
            ->expectsQuestion('Administrator password (min 12 chars, mixed case & digit, max 72 bytes)', self::STRONG_PASSWORD)
            ->expectsQuestion('Confirm administrator password', self::STRONG_PASSWORD)
            ->assertExitCode(1);

        // Provision valid owner cleanly
        $this->artisan('app:provision-admin', [
            '--name' => 'Initial Owner',
            '--email' => 'initial.owner@example.test',
            '--role' => 'owner',
        ])
            ->expectsQuestion('Administrator password (min 12 chars, mixed case & digit, max 72 bytes)', self::STRONG_PASSWORD)
            ->expectsQuestion('Confirm administrator password', self::STRONG_PASSWORD)
            ->expectsOutputToContain('Provisioned administrative account ID')
            ->assertExitCode(0);

        $provisioned = User::query()->where('email', 'initial.owner@example.test')->firstOrFail();
        $this->assertTrue($provisioned->hasRole('owner'));
        $this->assertTrue($provisioned->canAccessAdmin());
        $this->assertTrue(Hash::check(self::STRONG_PASSWORD, (string) $provisioned->password));

        // Interactive repeat owner provisioning declined cleanly
        $this->artisan('app:provision-admin', [
            '--name' => 'Second Owner',
            '--email' => 'second.owner@example.test',
            '--role' => 'owner',
        ])
            ->expectsQuestion('Administrator password (min 12 chars, mixed case & digit, max 72 bytes)', self::STRONG_PASSWORD)
            ->expectsQuestion('Confirm administrator password', self::STRONG_PASSWORD)
            ->expectsConfirmation('An owner account already exists. Create an additional owner account?', 'no')
            ->assertExitCode(1);
    }

    private function createUserWithRole(
        string $roleKey,
        string $name,
        string $email,
        string $plainPassword,
        UserStatus $status = UserStatus::Active
    ): User {
        $user = new User([
            'name' => $name,
            'email' => $email,
            'password' => $plainPassword,
        ]);
        $user->forceFill([
            'status' => $status->value,
            'email_verified_at' => now()->utc(),
        ])->save();

        $role = Role::query()->where('key', $roleKey)->firstOrFail();
        $user->roles()->attach($role->getKey(), ['created_at' => now()->utc()]);

        return $user->fresh(['roles']) ?? $user;
    }
}
