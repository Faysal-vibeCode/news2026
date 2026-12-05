<?php

namespace Tests\Feature;

use App\Exceptions\AiOperationException;
use App\Models\AiProvider;
use App\Models\AiRun;
use App\Models\Role;
use App\Models\User;
use App\Services\Ai\AiTransport;
use App\Services\Ai\ProviderConfiguration;
use Database\Seeders\FoundationReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class OpenAiWorkloadIdentityTest extends TestCase
{
    use RefreshDatabase;

    private string $subjectFile;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(FoundationReferenceSeeder::class);
        $this->owner = User::factory()->create();
        $this->owner->roles()->attach(Role::where('key', 'owner')->firstOrFail());
        $this->actingAs($this->owner);

        $this->subjectFile = tempnam(storage_path('app/private'), 'workload-test-');
        file_put_contents($this->subjectFile, 'fixture.header.signature');
        config([
            'ai.allow_test_transport' => true,
            'ai.openai_workload.enabled' => true,
            'ai.openai_workload.identity_provider_id' => 'fixture_idp',
            'ai.openai_workload.service_account_id' => 'fixture_service',
            'ai.openai_workload.subject_token_file' => $this->subjectFile,
        ]);

        Http::preventStrayRequests();
    }

    protected function tearDown(): void
    {
        if (isset($this->subjectFile) && is_file($this->subjectFile)) {
            unlink($this->subjectFile);
        }

        parent::tearDown();
    }

    public function test_connect_uses_host_identity_renews_and_reconnects_without_storing_plaintext(): void
    {
        $exchange = 0;
        Http::fake([
            'https://auth.openai.com/oauth/token' => function ($request) use (&$exchange) {
                $exchange++;
                $this->assertSame('urn:ietf:params:oauth:grant-type:token-exchange', $request['grant_type']);
                $this->assertSame('fixture_idp', $request['identity_provider_id']);
                $this->assertSame('fixture_service', $request['service_account_id']);
                $this->assertSame($exchange === 1 ? 'fixture.header.signature' : 'renewed.header.signature', $request['subject_token']);
                $this->assertFalse($request->hasHeader('Authorization'));

                return Http::response($this->issued('fixture-access-'.$exchange));
            },
            'https://api.openai.com/v1/responses' => function ($request) use (&$exchange) {
                $this->assertTrue($request->hasHeader('Authorization', 'Bearer fixture-access-'.$exchange));

                return Http::response($this->connectionReply());
            },
        ]);

        $provider = $this->provider();
        $this->assertNull($provider->getRawOriginal('encrypted_credentials'));
        $this->verify($provider);
        $this->assertTrue(app(ProviderConfiguration::class)->ready($provider->refresh()));
        $this->assertSame(1, $exchange);
        $this->verify($provider, 'test');
        $this->assertSame(1, $exchange);
        $key = 'ai:workload:'.hash('sha256', json_encode(['openai', $provider->id, $provider->lock_version, ['fixture_idp', 'fixture_service', $this->subjectFile]], JSON_THROW_ON_ERROR));
        $this->assertIsString(Cache::get($key));
        $this->assertStringNotContainsString('fixture-access-1', Cache::get($key));

        file_put_contents($this->subjectFile, 'renewed.header.signature');
        $this->travel(61)->seconds();
        $this->verify($provider, 'test');
        $this->assertSame(2, $exchange);
        $this->verify($provider);
        $this->assertSame(3, $exchange);

        $this->get(route('admin.ai.providers.edit', $provider))->assertOk()
            ->assertSee('TEST ONLY')->assertSee('Reconnect')
            ->assertSee('value="workload_identity" selected', false)
            ->assertDontSee('fixture-access-3')->assertDontSee('renewed.header.signature');
        $this->post($this->action($provider, 'disconnect'), $this->request($provider))->assertRedirect();
        $this->assertNull(Cache::get($key));
        $this->assertFalse($provider->refresh()->is_active);
        $this->assertSame('DISCONNECTED', app(ProviderConfiguration::class)->status($provider));
    }

    public function test_live_gate_non_openai_config_and_public_subject_path_are_rejected(): void
    {
        Http::fake();
        $this->postJson(route('admin.ai.providers.store'), $this->providerData('gemini'))
            ->assertUnprocessable()->assertJsonValidationErrors('auth_method');

        $provider = $this->provider();
        config(['ai.allow_test_transport' => false, 'ai.live_requests_enabled' => false]);
        $this->postJson($this->action($provider, 'connect'), $this->request($provider))->assertUnprocessable();
        $this->assertSame('LIVE REQUESTS DISABLED', app(ProviderConfiguration::class)->status($provider));

        config(['ai.allow_test_transport' => true, 'ai.openai_workload.subject_token_file' => public_path('index.php')]);
        $this->expectException(AiOperationException::class);
        app(AiTransport::class)->send($provider, 'GET', '/models');
    }

    public function test_revoked_access_invalidates_previous_verification_without_retry(): void
    {
        $provider = $this->provider();
        Http::fake([
            'https://auth.openai.com/oauth/token' => Http::response($this->issued('fixture-access')),
            'https://api.openai.com/v1/responses' => Http::response($this->connectionReply()),
            'https://api.openai.com/v1/models' => Http::response([], 401),
        ]);
        $this->verify($provider);
        $this->post($this->action($provider, 'models'), $this->request($provider))->assertRedirect();
        $last = AiRun::where('ai_provider_id', $provider->id)->latest('id')->firstOrFail();
        $this->assertSame('failed', $last->status);
        $this->assertSame('INVALID CREDENTIALS', app(ProviderConfiguration::class)->status($provider->refresh()));
        $this->assertFalse(app(ProviderConfiguration::class)->ready($provider));
        Http::assertSentCount(3);
    }

    public function test_claude_uses_its_own_jwt_grant_and_workspace_scoped_bearer_token(): void
    {
        config([
            'ai.anthropic_workload.enabled' => true,
            'ai.anthropic_workload.federation_rule_id' => 'fdrl_fixture',
            'ai.anthropic_workload.organization_id' => '11111111-1111-4111-8111-111111111111',
            'ai.anthropic_workload.workspace_id' => 'wrkspc_fixture',
            'ai.anthropic_workload.service_account_id' => 'svac_fixture',
            'ai.anthropic_workload.subject_token_file' => $this->subjectFile,
        ]);
        Http::fake([
            'https://api.anthropic.com/v1/oauth/token' => function ($request) {
                $this->assertSame('urn:ietf:params:oauth:grant-type:jwt-bearer', $request['grant_type']);
                $this->assertSame('fixture.header.signature', $request['assertion']);
                $this->assertSame('fdrl_fixture', $request['federation_rule_id']);
                $this->assertSame('wrkspc_fixture', $request['workspace_id']);
                $this->assertSame('svac_fixture', $request['service_account_id']);
                $this->assertFalse($request->hasHeader('Authorization'));

                return Http::response(['access_token' => 'sk-ant-oat01-fixture', 'expires_in' => 90, 'token_type' => 'Bearer', 'scope' => 'user:inference']);
            },
            'https://api.anthropic.com/v1/messages' => function ($request) {
                $this->assertTrue($request->hasHeader('Authorization', 'Bearer sk-ant-oat01-fixture'));

                return Http::response(['model' => 'fixture-model', 'stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => '{"ok":true}']]]);
            },
        ]);

        $this->post(route('admin.ai.providers.store'), $this->providerData('anthropic'))->assertRedirect()->assertSessionHasNoErrors();
        $provider = AiProvider::where('provider_key', 'anthropic')->sole();
        $this->verify($provider);
        $this->assertTrue(app(ProviderConfiguration::class)->ready($provider->refresh()));
        Http::assertSentCount(2);
    }

    public function test_rejected_renewal_clears_verification_without_exposing_the_provider_body(): void
    {
        $provider = $this->provider();
        Http::fake([
            'https://auth.openai.com/oauth/token' => Http::sequence()
                ->push($this->issued('fixture-access'))
                ->push(['error' => 'invalid_grant', 'error_description' => 'private-provider-detail'], 400),
            'https://api.openai.com/v1/responses' => Http::response($this->connectionReply()),
        ]);

        $this->verify($provider);
        $this->travel(61)->seconds();
        $this->post($this->action($provider, 'models'), $this->request($provider))->assertRedirect();
        $run = AiRun::where('ai_provider_id', $provider->id)->latest('id')->firstOrFail();
        $this->assertSame('WORKLOAD IDENTITY REJECTED', $run->error_category);
        $this->assertStringNotContainsString('private-provider-detail', $run->error_message_redacted);
        $this->assertFalse(app(ProviderConfiguration::class)->ready($provider->refresh()));
        Http::assertSentCount(3);
    }

    private function verify(AiProvider $provider, string $action = 'connect'): void
    {
        $this->post($this->action($provider, $action), $this->request($provider))->assertRedirect();
        $this->assertSame('completed', AiRun::where('ai_provider_id', $provider->id)->latest('id')->firstOrFail()->status);
    }

    private function action(AiProvider $provider, string $action): string
    {
        return route('admin.ai.providers.action', ['provider' => $provider, 'action' => $action]);
    }

    private function request(AiProvider $provider): array
    {
        return ['version' => $provider->lock_version, 'confirm' => 'yes', 'request_token' => (string) Str::uuid()];
    }

    private function provider(): AiProvider
    {
        $this->post(route('admin.ai.providers.store'), $this->providerData())->assertRedirect()->assertSessionHasNoErrors();

        return AiProvider::where('provider_key', 'openai')->sole();
    }

    private function providerData(string $candidate = 'openai'): array
    {
        return [
            'provider_key' => $candidate, 'display_name' => 'Fixture Workload', 'endpoint' => config('ai.providers.'.$candidate.'.endpoint'),
            'auth_method' => 'workload_identity', 'model_identifier' => 'fixture-model', 'is_active' => true,
            'structured_output' => false, 'timeout_seconds' => 15, 'daily_quota_limit' => 40,
            'max_output_tokens' => 500, 'daily_token_limit' => 50000, 'max_concurrent' => 2,
        ];
    }

    private function issued(string $token): array
    {
        return [
            'access_token' => $token, 'token_type' => 'Bearer', 'expires_in' => 120,
            'issued_token_type' => 'urn:ietf:params:oauth:token-type:access_token',
        ];
    }

    private function connectionReply(): array
    {
        return [
            'status' => 'completed', 'model' => 'fixture-model',
            'output' => [['type' => 'message', 'role' => 'assistant', 'content' => [['type' => 'output_text', 'text' => '{"ok":true}']]]],
        ];
    }
}
