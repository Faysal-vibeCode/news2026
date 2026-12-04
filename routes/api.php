<?php

use App\Http\Controllers\Api\SystemStatusController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Internal JSON endpoints use standardized envelopes and rate limiters.
| Administrative endpoints remain deferred until Phase 04 access controls.
|
*/

Route::prefix('v1')
    ->name('api.v1.')
    ->middleware('throttle:api-public')
    ->group(function (): void {
        Route::get('/system/status', SystemStatusController::class)->name('system.status');
    });
