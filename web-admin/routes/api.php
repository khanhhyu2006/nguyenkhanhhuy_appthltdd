<?php

use App\Http\Controllers\Api\V1\Tenant\AuthController;
use App\Http\Controllers\Api\V1\Tenant\CommunityPostController;
use App\Http\Controllers\Api\V1\Tenant\LeaseRequestController;
use App\Http\Controllers\Api\V1\Tenant\OverviewController;
use App\Http\Controllers\Api\V1\Tenant\ParcelRequestController;
use App\Http\Controllers\Api\V1\Tenant\RepairController;
use App\Http\Middleware\Api\V1\EnsureTenantAccess;
use Illuminate\Support\Facades\Route;

// API v1 / tenant authentication. This endpoint issues a short-lived Sanctum token.
Route::prefix('v1/tenant')->name('api.v1.tenant.')->group(function (): void {
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:6,1')->name('auth.login');

    // All tenant resources require both a valid Sanctum token and an active tenant account.
    Route::middleware(['auth:sanctum', EnsureTenantAccess::class, 'throttle:120,1'])->group(function (): void {
        // Home payload: leases, monthly invoices, alerts, repair history, and community feeds.
        Route::get('/overview', [OverviewController::class, 'show'])->name('overview');

        Route::middleware('abilities:tenant:write')->group(function (): void {
            // Session lifecycle.
            Route::post('/logout', [AuthController::class, 'logout'])->name('auth.logout');

            // Tenant support: maintenance reports and lease renewal / move-out requests.
            Route::post('/repairs', [RepairController::class, 'store'])
                ->middleware('throttle:10,1')->name('repairs.store');
            Route::post('/lease-requests', [LeaseRequestController::class, 'store'])
                ->middleware('throttle:10,1')->name('lease-requests.store');

            // Neighbor support: parcel hand-off requests.
            Route::prefix('parcels')->name('parcels.')->group(function (): void {
                Route::post('/', [ParcelRequestController::class, 'store'])
                    ->middleware('throttle:8,1')->name('store');
                Route::post('/{parcel}/claim', [ParcelRequestController::class, 'claim'])
                    ->middleware('throttle:10,1')->whereNumber('parcel')->name('claim');
                Route::post('/{parcel}/complete', [ParcelRequestController::class, 'complete'])
                    ->middleware('throttle:10,1')->whereNumber('parcel')->name('complete');
            });

            // Community: group-buy, marketplace, roommate, and sublease posts.
            Route::prefix('community-posts')->name('community-posts.')->group(function (): void {
                Route::post('/', [CommunityPostController::class, 'store'])
                    ->middleware('throttle:8,1')->name('store');
                Route::post('/{post}/join', [CommunityPostController::class, 'join'])
                    ->middleware('throttle:10,1')->whereNumber('post')->name('join');
                Route::post('/{post}/close', [CommunityPostController::class, 'close'])
                    ->middleware('throttle:10,1')->whereNumber('post')->name('close');
            });
        });
    });
});
