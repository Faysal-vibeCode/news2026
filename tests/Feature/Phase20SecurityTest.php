<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class Phase20SecurityTest extends TestCase
{
    public function test_admin_redirect_to_sign_in_has_private_no_store_policy(): void
    {
        $response = $this->get('/admin/settings/seo')
            ->assertRedirect(route('admin.login'));

        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        $this->assertTrue($response->headers->hasCacheControlDirective('private'));
    }

    public function test_status_keeps_its_read_only_contract_without_cross_origin_permissions(): void
    {
        $this->getJson('/api/v1/system/status')
            ->assertOk()
            ->assertJsonPath('data.status', 'ok')
            ->assertHeaderMissing('Access-Control-Allow-Origin');

        $this->getJson('/api/v1/system/status', ['Origin' => 'https://example.invalid'])
            ->assertOk()
            ->assertHeaderMissing('Access-Control-Allow-Origin');

        $this->options('/api/v1/system/status', [], [
            'Origin' => 'https://example.invalid',
            'Access-Control-Request-Method' => 'GET',
        ])
            ->assertNoContent()
            ->assertHeaderMissing('Access-Control-Allow-Origin')
            ->assertHeaderMissing('Access-Control-Allow-Credentials');
    }

    public function test_unused_local_file_serving_routes_are_absent(): void
    {
        $this->assertFalse(Route::has('storage.local'));
        $this->assertFalse(Route::has('storage.local.upload'));
        $this->assertTrue(Route::has('admin.media.preview'));
    }

    public function test_production_configuration_enforces_cookie_flags_and_disables_debug(): void
    {
        $originalEnvironment = $_ENV;
        $originalServer = $_SERVER;
        $settings = [
            'APP_ENV' => 'production',
            'APP_DEBUG' => 'true',
            'SESSION_SECURE_COOKIE' => 'false',
            'SESSION_HTTP_ONLY' => 'false',
        ];

        try {
            $_ENV = $settings + $_ENV;
            $_SERVER = $settings + $_SERVER;

            $app = require config_path('app.php');
            $session = require config_path('session.php');
            $this->assertFalse($app['debug']);
            $this->assertTrue($session['secure']);
            $this->assertTrue($session['http_only']);
        } finally {
            $_ENV = $originalEnvironment;
            $_SERVER = $originalServer;
        }
    }
}
