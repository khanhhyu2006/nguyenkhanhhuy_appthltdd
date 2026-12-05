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
        // Session lifecycle.
        Route::post('/logout', [AuthController::class, 'logout'])->name('auth.logout');

        // Home payload: leases, monthly invoices, alerts, repair history, and community feeds.
        Route::get('/overview', [OverviewController::class, 'show'])->name('overview');

        // Tenant support: maintenance reports and lease renewal / move-out requests.
        Route::post('/repairs', [RepairController::class, 'store'])
            ->middleware('throttle:10,1')->name('repairs.store');
        Route::post('/lease-requests', [LeaseRequestController::class, 'store'])
            ->middleware('throttle:10,1')->name('lease-requests.store');

        // Parcel Buddy: request a neighbor to receive a package and track hand-off.
        Route::post('/parcels', [ParcelRequestController::class, 'store'])
            ->middleware('throttle:8,1')->name('parcels.store');
        Route::post('/parcels/{parcel}/claim', [ParcelRequestController::class, 'claim'])
            ->middleware('throttle:10,1')->whereNumber('parcel')->name('parcels.claim');
        Route::post('/parcels/{parcel}/complete', [ParcelRequestController::class, 'complete'])
            ->middleware('throttle:10,1')->whereNumber('parcel')->name('parcels.complete');

        // Community listings: group-buy, marketplace, roommate, and sublease posts.
        Route::post('/community-posts', [CommunityPostController::class, 'store'])
            ->middleware('throttle:8,1')->name('community-posts.store');
        Route::post('/community-posts/{post}/join', [CommunityPostController::class, 'join'])
            ->middleware('throttle:10,1')->whereNumber('post')->name('community-posts.join');
        Route::post('/community-posts/{post}/close', [CommunityPostController::class, 'close'])
            ->middleware('throttle:10,1')->whereNumber('post')->name('community-posts.close');
    });
});
