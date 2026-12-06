<?php

namespace Tests\Feature;

use App\Models\AiProvider;
use App\Models\AiRun;
use App\Models\Role;
use App\Models\User;
use App\Services\Ai\AiEngine;
use App\Services\Ai\ClaudeOAuth;
use App\Services\Ai\ProviderConfiguration;
use Database\Seeders\FoundationReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class AiConnectionsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(FoundationReferenceSeeder::class);
        $this->owner = User::factory()->create();
        $this->owner->roles()->attach(Role::where('key', 'owner')->sole());
        $this->actingAs($this->owner);
        Http::preventStrayRequests();
    }

    public function test_tabs_and_quick_connect_preserve_keys_versions_and_verify_only_explicitly(): void
    {
        $index = route('admin.ai.providers.index');
        $connect = route('admin.ai.providers.quick-connect');
        $key = 'fixture-only-never-display-this-key';
        $this->get($index)->assertOk()->assertSeeInOrder(['API Key', 'Local', 'SSO Login', 'Open Router', 'OmniRouter', 'Custom Config'])
            ->assertSee('Enter your OpenAI API key');
        $this->get($index.'?tab=sso')->assertOk()->assertSee('Claude organization')->assertSee('Configure OpenAI');
        $this->get($index.'?tab=local')->assertOk()->assertSee('Enable Ollama');
        $this->get($index.'?tab=urls')->assertOk()->assertSee('Configure the approved HTTPS API endpoint');
        $this->get($index.'?tab=openrouter')->assertOk()->assertSee('Enter your OpenRouter API key');
        $this->get($index.'?tab=omnirouter')->assertOk()->assertSee('Enter your OmniRouter API key');

        $this->from($index)->post($connect, [
            'tab' => 'keys', 'api_key' => ['openai' => $key, 'gemini' => 'a'], 'model' => ['openai' => 'fixture-model'],
        ])->assertSessionHasErrors('api_key.gemini')->assertSessionMissing('_old_input.api_key');
        $this->assertDatabaseCount('ai_providers', 0);
        $this->post($connect, [
            'tab' => 'keys', 'api_key' => ['openai' => $key, 'gemini' => 'fixture-google-key'],
            'model' => ['openai' => 'fixture-model'],
        ])->assertSessionHasNoErrors()->assertRedirect($index.'?tab=keys');
        $provider = AiProvider::where('provider_key', 'openai')->sole();
        $this->assertSame($key, $provider->encrypted_credentials['api_key']);
        $this->assertStringNotContainsString($key, $provider->getRawOriginal('encrypted_credentials'));
        $this->assertFalse(AiProvider::where('provider_key', 'gemini')->sole()->is_active);
        $this->get($index)->assertOk()->assertDontSee($key)->assertDontSee('fixture-google-key');
        $this->post($connect, ['tab' => 'keys', 'api_key' => ['openai' => 'fixture-stale-key']])
            ->assertSessionHasErrors('model.openai');
        $this->assertSame($key, $provider->refresh()->encrypted_credentials['api_key']);
        Http::assertNothingSent();

        config(['ai.allow_test_transport' => true]);
        Http::fake(['https://api.openai.com/v1/responses' => Http::response([
            'model' => 'fixture-model', 'status' => 'completed', 'output' => [
                ['type' => 'message', 'role' => 'assistant', 'content' => [['type' => 'output_text', 'text' => '{"ok":true}']]],
            ],
        ])]);
        $this->verify($provider);
        Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Bearer '.$key));
        $this->post($connect, [
            'tab' => 'keys', 'model' => ['openai' => 'fixture-model'], 'version' => ['openai' => $provider->lock_version],
        ])->assertSessionHas('status', 'Configuration saved. Model verification requested for 1 provider(s).');
        $this->assertTrue(app(ProviderConfiguration::class)->ready($provider->refresh()));
        Http::assertSentCount(2);
    }

    public function test_loopback_openrouter_and_host_approved_custom_endpoints_use_chat_completions(): void
    {
        config([
            'ai.local_enabled' => true,
            'ai.providers.custom.endpoint' => 'https://provider.example.test/v1',
        ]);
        $connect = route('admin.ai.providers.quick-connect');
        $this->postJson($connect, ['tab' => 'urls', 'api_key' => ['openrouter' => 'fixture-bad-tab']])
            ->assertUnprocessable()->assertJsonValidationErrors('api_key');
        $this->post($connect, ['tab' => 'local', 'model' => ['local' => 'fixture-local']])->assertSessionHasNoErrors();
        $this->post($connect, [
            'tab' => 'openrouter', 'api_key' => ['openrouter' => 'fixture-router-key'], 'model' => ['openrouter' => 'fixture-router'],
        ])->assertSessionHasNoErrors();
        $this->postJson($connect, [
            'tab' => 'urls', 'api_key' => ['custom' => 'fixture-custom-key'], 'model' => ['custom' => 'fixture-custom'],
            'endpoint' => 'http://169.254.169.254/latest/meta-data',
        ])->assertUnprocessable()->assertJsonValidationErrors('endpoint');
        $this->post($connect, [
            'tab' => 'urls', 'api_key' => ['custom' => 'fixture-custom-key'], 'model' => ['custom' => 'fixture-custom'],
        ])->assertSessionHasNoErrors();
        $this->post($connect, [
            'tab' => 'omnirouter', 'api_key' => ['omnirouter' => 'fixture-omnirouter-key'], 'model' => ['omnirouter' => 'fixture-omni-model'],
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('ai_providers', 4);
        config(['ai.allow_test_transport' => true]);
        Http::fake([
            'http://127.0.0.1:11434/v1/chat/completions' => fn (Request $request) => $this->chatReply($request, null),
            'https://openrouter.ai/api/v1/chat/completions' => fn (Request $request) => $this->chatReply($request, 'fixture-router-key'),
            'https://omnirouter.app/api/v1/chat/completions' => fn (Request $request) => $this->chatReply($request, 'fixture-omnirouter-key'),
            'https://provider.example.test/v1/chat/completions' => fn (Request $request) => $this->chatReply($request, 'fixture-custom-key'),
        ]);
        foreach (AiProvider::all() as $provider) {
            $this->verify($provider);
        }

        config(['ai.providers.custom.endpoint' => 'http://192.168.0.1/v1']);
        $this->get(route('admin.ai.providers.index', ['tab' => 'urls']))->assertOk()
            ->assertDontSee('192.168.0.1')->assertSee('approved HTTPS API endpoint');
    }

    public function test_claude_approval_binds_pkce_session_and_provider_and_rotates_encrypted_tokens(): void
    {
        $file = tempnam(storage_path('app/private'), 'claude-oauth-');
        file_put_contents($file, 'fixture.client.assertion');
        try {
            config([
                'ai.allow_test_transport' => true, 'ai.claude_oauth.enabled' => true,
                'ai.claude_oauth.client_id' => 'clid_TestFixture123', 'ai.claude_oauth.user_profile_id' => 'uprof_TestFixture123',
                'ai.claude_oauth.assertion_file' => $file,
            ]);
            $provider = app(ProviderConfiguration::class)->save(null, [
                'provider_key' => 'anthropic', 'display_name' => 'Claude fixture',
                'endpoint' => config('ai.providers.anthropic.endpoint'), 'auth_method' => ClaudeOAuth::METHOD,
                'model_identifier' => 'fixture-claude', 'is_active' => false, 'daily_quota_limit' => 20, 'timeout_seconds' => 30,
                'structured_output' => false, 'max_output_tokens' => 2000, 'daily_token_limit' => 100000, 'max_concurrent' => 1,
            ], $this->owner);
            $state = $challenge = '';
            Http::fake([
                'https://auth.claude.com/v1/oauth/par' => function (Request $request) use (&$state, &$challenge) {
                    $state = $request['state'];
                    $challenge = $request['code_challenge'];
                    $this->assertSame('S256', $request['code_challenge_method']);
                    $this->assertSame('fixture.client.assertion', $request['client_assertion']);
                    $this->assertSame('billing:attribution offline_access', $request['scope']);

                    return Http::response(['request_uri' => 'urn:fixture:approval', 'expires_in' => 600], 201);
                },
                'https://auth.claude.com/v1/oauth/token' => function (Request $request) use (&$challenge) {
                    $initial = $request['grant_type'] === 'authorization_code';
                    if ($initial) {
                        $this->assertSame($challenge, rtrim(strtr(base64_encode(hash('sha256', $request['code_verifier'], true)), '+/', '-_'), '='));
                    } else {
                        $this->assertSame('fixture-refresh-1', $request['refresh_token']);
                    }

                    return Http::response([
                        'access_token' => $initial ? 'fixture-access-1' : 'fixture-access-2',
                        'refresh_token' => $initial ? 'fixture-refresh-1' : 'fixture-refresh-2',
                        'expires_in' => 120, 'refresh_token_expires_in' => 1200, 'token_type' => 'Bearer',
                        'scope' => 'workspace:inference',
                    ] + ($initial ? ['connection_id' => 'ocon_Test123'] : []));
                },
                'https://api.anthropic.com/v1/messages' => function (Request $request) {
                    $this->assertTrue($request->hasHeader('Authorization', 'Bearer fixture-access-2'));

                    return Http::response(['model' => 'fixture-claude', 'stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => '{"ok":true}']]]);
                },
                'https://auth.claude.com/v1/oauth/revoke' => Http::response(['revoked_connection_ids' => ['ocon_Test123']]),
            ]);

            $this->post(route('admin.ai.claude.link', $provider), ['confirm' => 'yes', 'version' => $provider->lock_version])
                ->assertRedirect('https://auth.claude.com/oauth/authorize?client_id=clid_TestFixture123&request_uri=urn%3Afixture%3Aapproval');
            $this->get(route('admin.ai.claude.callback', ['state' => $state, 'iss' => 'https://other.example', 'code' => 'fixture-code']))
                ->assertSessionHasErrors('claude_oauth');
            Http::assertSentCount(1);
            $callback = route('admin.ai.claude.callback', ['state' => $state, 'iss' => ClaudeOAuth::ISSUER, 'code' => 'fixture-code']);
            $this->get($callback)->assertRedirect(route('admin.ai.providers.edit', $provider));
            $this->get($callback)->assertSessionHasErrors('claude_oauth');
            $provider->refresh();
            $this->assertFalse($provider->is_active);
            $this->assertStringNotContainsString('fixture-refresh-1', $provider->getRawOriginal('encrypted_credentials'));
            $this->get(route('admin.ai.providers.edit', $provider))->assertOk()->assertDontSee('fixture-refresh-1');
            $provider->update(['is_active' => true]);
            $this->travel(90)->seconds();
            $this->verify($provider);
            $this->assertSame('fixture-refresh-2', $provider->refresh()->encrypted_credentials['refresh_token']);
            $this->assertTrue(app(ProviderConfiguration::class)->disconnect($provider, $provider->lock_version, $this->owner));
            $this->assertNull($provider->refresh()->encrypted_credentials);
            Http::assertSentCount(5);
        } finally {
            unlink($file);
        }
    }

    private function verify(AiProvider $provider): void
    {
        $engine = app(AiEngine::class);
        $attempt = $engine->reserve($provider, ['request_token' => (string) Str::uuid()], $this->owner, 'connection');
        $engine->execute($attempt->id);
        $run = AiRun::findOrFail($attempt->id);
        $this->assertSame('completed', $run->status, $run->error_category ?? '');
        $this->assertTrue(app(ProviderConfiguration::class)->ready($provider->refresh()));
    }

    private function chatReply(Request $request, ?string $key)
    {
        $this->assertSame($key === null ? [] : ['Bearer '.$key], $request->header('Authorization'));
        $this->assertFalse($request['stream']);

        return Http::response([
            'model' => $request['model'], 'choices' => [
                ['finish_reason' => 'stop', 'message' => ['role' => 'assistant', 'content' => '{"ok":true}']],
            ],
        ]);
    }
}
