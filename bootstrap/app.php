<?php

use App\Exceptions\AiOperationException;
use App\Exceptions\DomainConflictException;
use App\Exceptions\MediaStorageException;
use App\Http\Middleware\AssignRequestCorrelationId;
use App\Http\Middleware\AttachSecurityHeaders;
use App\Http\Middleware\EnsureActiveAdminAccess;
use App\Http\Middleware\EnsureAdminPasswordRecoveryEnabled;
use App\Http\Middleware\EnsureCanonicalHost;
use App\Http\Middleware\EnsureLocaleContext;
use App\Http\Middleware\PreventPrivateResponseCaching;
use App\Http\Middleware\SharePublicSite;
use App\Services\Social\SocialFailure;
use App\Support\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Contracts\Session\Middleware\AuthenticatesSessions;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\HandlePrecognitiveRequests;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Middleware\ThrottleRequestsWithRedis;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::middleware('web')->group(base_path('routes/admin.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(AssignRequestCorrelationId::class);
        $middleware->trustProxies(headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO | Request::HEADER_X_FORWARDED_PORT);
        $middleware->append(AttachSecurityHeaders::class);
        $middleware->append(EnsureCanonicalHost::class);
        $middleware->priority([
            HandlePrecognitiveRequests::class,
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            PreventPrivateResponseCaching::class,
            StartSession::class,
            ShareErrorsFromSession::class,
            AuthenticatesRequests::class,
            ThrottleRequests::class,
            ThrottleRequestsWithRedis::class,
            AuthenticatesSessions::class,
            EnsureActiveAdminAccess::class,
            Authorize::class,
            SubstituteBindings::class,
        ]);

        $middleware->redirectGuestsTo(static fn (Request $request): string => route('admin.login'));
        $middleware->redirectUsersTo(static fn (Request $request): string => route('admin.dashboard'));

        $middleware->api(append: [
            PreventPrivateResponseCaching::class,
        ]);

        $middleware->alias([
            'admin.active' => EnsureActiveAdminAccess::class,
            'admin.recovery' => EnsureAdminPasswordRecoveryEnabled::class,
            'authenticate.session' => AuthenticateSession::class,
            'locale.context' => EnsureLocaleContext::class,
            'public.site' => SharePublicSite::class,
            'no.cache' => PreventPrivateResponseCaching::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['_token', 'token', 'api_key', 'encrypted_credentials', 'bot_token', 'code', 'state', 'snippet', 'credentials', 'verifier', 'client_secret', 'app_secret', 'access_token', 'refresh_token', 'subject_token', 'identity_token', 'private_key']);
        $exceptions->dontReport([SocialFailure::class]);
        $exceptions->render(function (SocialFailure $error, Request $request) {
            return $request->expectsJson() ? ApiResponse::error($error->getMessage(), 422) : back()->withErrors(['social' => $error->getMessage()]);
        });
        $exceptions->render(function (AiOperationException $error, Request $request) {
            return $request->expectsJson() ? ApiResponse::error($error->getMessage(), 422) : back()->withErrors(['ai' => $error->getMessage()]);
        });
        $exceptions->render(function (MediaStorageException $error, Request $request) {
            return $request->expectsJson() ? ApiResponse::error($error->getMessage(), 503) : response()->view('errors.503', [], 503);
        });
        $isJsonRequest = static fn (Request $request): bool => $request->is('api/*') || $request->expectsJson();
        $requestId = static fn (Request $request): ?string => is_string($id = $request->attributes->get('correlation_id')) ? $id : null;

        $exceptions->shouldRenderJsonWhen(static fn (Request $request, Throwable $e): bool => $isJsonRequest($request));

        $exceptions->render(function (ValidationException $e, Request $request) use ($isJsonRequest, $requestId) {
            if ($isJsonRequest($request)) {
                return ApiResponse::error('Validation failed.', 422, $e->errors(), $requestId($request));
            }
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) use ($isJsonRequest, $requestId) {
            if ($isJsonRequest($request)) {
                return ApiResponse::error('Unauthenticated.', 401, [], $requestId($request));
            }
        });

        $exceptions->render(function (AuthorizationException|AccessDeniedHttpException $e, Request $request) use ($isJsonRequest, $requestId) {
            $rawPath = preg_replace('/[\x00-\x1F\x7F]/', '', '/'.ltrim($request->path(), '/')) ?? '/';
            Log::warning('Authorization denied.', [
                'correlation_id' => $requestId($request),
                'actor_id' => $request->user()?->getAuthIdentifier(),
                'method' => $request->getMethod(),
                'route' => $request->route()?->getName(),
                'path' => mb_substr($rawPath, 0, 200),
                'ip' => $request->ip(),
            ]);

            if ($isJsonRequest($request)) {
                return ApiResponse::error('Forbidden.', 403, [], $requestId($request));
            }
        });

        $exceptions->render(function (NotFoundHttpException|ModelNotFoundException $e, Request $request) use ($isJsonRequest, $requestId) {
            if ($isJsonRequest($request)) {
                return ApiResponse::error('Resource not found.', 404, [], $requestId($request));
            }
        });

        $exceptions->render(function (MethodNotAllowedHttpException $e, Request $request) use ($isJsonRequest, $requestId) {
            if ($isJsonRequest($request)) {
                return ApiResponse::error('Method not allowed.', 405, [], $requestId($request));
            }
        });

        $exceptions->render(function (DomainConflictException $e, Request $request) use ($isJsonRequest, $requestId) {
            if ($isJsonRequest($request)) {
                return ApiResponse::error($e->getMessage(), 409, [], $requestId($request));
            }

            return response()->view('errors.409', ['message' => $e->getMessage()], 409);
        });

        $exceptions->render(function (ThrottleRequestsException $e, Request $request) use ($isJsonRequest, $requestId) {
            if ($isJsonRequest($request)) {
                return ApiResponse::error('Too many requests. Please try again later.', 429, [], $requestId($request))
                    ->withHeaders($e->getHeaders());
            }
        });

        $exceptions->render(function (QueryException $e, Request $request) use ($isJsonRequest, $requestId) {
            if ($isJsonRequest($request)) {
                return ApiResponse::error('Database service temporarily unavailable.', 503, [], $requestId($request));
            }

            if (! config('app.debug')) {
                return response()->view('errors.503', [], 503);
            }
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) use ($isJsonRequest, $requestId) {
            if ($isJsonRequest($request)) {
                $status = $e->getStatusCode();
                $message = $status >= 500 ? 'Server error.' : ($e->getMessage() ?: 'Request failed.');

                return ApiResponse::error($message, $status, [], $requestId($request));
            }
        });

        $exceptions->render(function (Throwable $e, Request $request) use ($isJsonRequest, $requestId) {
            if ($isJsonRequest($request)) {
                return ApiResponse::error('An unexpected server error occurred.', 500, [], $requestId($request));
            }

            if (
                ! config('app.debug')
                && ! $e instanceof HttpExceptionInterface
                && ! $e instanceof ValidationException
                && ! $e instanceof AuthenticationException
                && ! $e instanceof AuthorizationException
                && ! $e instanceof QueryException
            ) {
                return response()->view('errors.500', [], 500);
            }
        });
    })->create();
