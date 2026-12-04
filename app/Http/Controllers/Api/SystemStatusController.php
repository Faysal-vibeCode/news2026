<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Foundation\ResolveSystemStatusRequest;
use App\Services\SiteConfigurationService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * Read-only internal system status and public configuration endpoint.
 */
class SystemStatusController extends Controller
{
    public function __invoke(
        ResolveSystemStatusRequest $request,
        SiteConfigurationService $siteConfig
    ): JsonResponse {
        $bundle = $siteConfig->getPublicBundle($request->validated('locale'));

        return ApiResponse::success(
            data: [
                'status' => 'ok',
                'locale' => $bundle['locale'],
                'active_locales' => $bundle['active_locales'],
                'public_settings' => $bundle['settings'],
                'navigation' => $bundle['navigation'],
            ],
            message: 'System foundation operational.',
            status: 200,
            requestId: $this->requestId($request)
        );
    }
}
