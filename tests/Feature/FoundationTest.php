<?php

namespace Tests\Feature;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    public function test_p01_t01_laravel_13_application_boots_and_health_route_responds(): void
    {
        $this->assertTrue($this->app->isBooted());
        $this->assertStringStartsWith('13.', $this->app->version());

        $this->get('/up')->assertStatus(200);
    }

    public function test_p01_t02_and_t03_root_route_renders_blade_with_bootstrap_and_minified_jquery(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/html; charset=utf-8');
        $response->assertSee(config('app.name'), false);
        $response->assertSee('assets/vendor/bootstrap/bootstrap.min.css', false);
        $response->assertSee('assets/vendor/jquery/jquery.min.js', false);
        $response->assertSee('assets/vendor/bootstrap/bootstrap.bundle.min.js', false);
        $response->assertSee('assets/css/app.css', false);
        $response->assertSee('assets/js/app.js', false);
        $response->assertDontSee('tailwindcss', false);
        $response->assertDontSee('fonts.bunny.net', false);
    }

    public function test_p01_t04_and_t05_configuration_and_app_key_are_loaded(): void
    {
        $this->assertSame('UTC', config('app.timezone'));
        $this->assertSame('mysql', config('database.default'));
        $this->assertSame('s3', config('filesystems.disks.s3.driver'));
        $this->assertTrue((bool) config('session.http_only'));
        $this->assertSame('lax', config('session.same_site'));

        $key = (string) config('app.key');
        $this->assertNotEmpty($key);
        $this->assertTrue(
            str_starts_with($key, 'base64:') || strlen($key) >= 32,
            'APP_KEY must be a valid Laravel encryption key.'
        );
    }

    public function test_p01_t06_default_exception_handling_returns_safe_404_without_stack_trace_when_debug_off(): void
    {
        $this->get('/non-existent-foundation-check')->assertStatus(404);

        config(['app.debug' => false]);
        $handler = $this->app->make(ExceptionHandler::class);
        $request = Request::create('/non-existent-foundation-check', 'GET');
        $rendered = $handler->render($request, new NotFoundHttpException('Not Found'));

        $this->assertSame(404, $rendered->getStatusCode());
        $this->assertStringNotContainsString('NotFoundHttpException', $rendered->getContent());
    }

    public function test_p01_t07_application_logging_writes_to_single_channel(): void
    {
        $this->assertSame('stack', config('logging.default'));

        $tempLog = storage_path('logs/phase01-test.log');
        @unlink($tempLog);

        try {
            Log::build([
                'driver' => 'single',
                'path' => $tempLog,
                'level' => 'debug',
            ])->info('phase01_foundation_log_ok');

            $this->assertFileExists($tempLog);
            $this->assertStringContainsString('phase01_foundation_log_ok', (string) file_get_contents($tempLog));
        } finally {
            @unlink($tempLog);
        }
    }

    public function test_p01_t08_public_entry_point_and_sensitive_files_are_isolated(): void
    {
        $this->assertFileExists(public_path('index.php'));
        $this->assertFileDoesNotExist(public_path('.env'));
        $this->assertFileDoesNotExist(public_path('composer.json'));
        $this->assertFileDoesNotExist(public_path('composer.lock'));

        $this->get('/.env')->assertStatus(404);
        $this->get('/composer.json')->assertStatus(404);
    }

    public function test_p01_t09_and_t10_dependencies_assets_and_environment_isolation_are_valid(): void
    {
        $composer = json_decode((string) file_get_contents(base_path('composer.json')), true);
        $this->assertSame('^13.0', $composer['require']['laravel/framework'] ?? null);
        $this->assertFileExists(base_path('composer.lock'));

        $package = json_decode((string) file_get_contents(base_path('package.json')), true);
        $devDeps = $package['devDependencies'] ?? [];
        $this->assertArrayHasKey('bootstrap', $devDeps);
        $this->assertArrayHasKey('jquery', $devDeps);
        $this->assertArrayNotHasKey('tailwindcss', $devDeps);
        $this->assertArrayNotHasKey('@tailwindcss/vite', $devDeps);

        $this->assertFileExists(public_path('assets/vendor/bootstrap/bootstrap.min.css'));
        $this->assertFileExists(public_path('assets/vendor/bootstrap/bootstrap.bundle.min.js'));
        $this->assertFileExists(public_path('assets/vendor/jquery/jquery.min.js'));

        $gitignore = (string) file_get_contents(base_path('.gitignore'));
        $this->assertStringContainsString('.env', $gitignore);
        $this->assertStringContainsString('/vendor', $gitignore);
        $this->assertStringContainsString('/node_modules', $gitignore);
        $this->assertStringNotContainsString('composer.lock', $gitignore);

        $envExample = (string) file_get_contents(base_path('.env.example'));
        $this->assertMatchesRegularExpression('/^APP_KEY=\s*$/m', $envExample);
        $this->assertMatchesRegularExpression('/^AWS_SECRET_ACCESS_KEY=\s*$/m', $envExample);
        $this->assertStringNotContainsString('DB_CONNECTION=sqlite', $envExample);

        $phpunit = (string) file_get_contents(base_path('phpunit.xml'));
        $this->assertStringNotContainsString('value="sqlite"', $phpunit);
    }
}
