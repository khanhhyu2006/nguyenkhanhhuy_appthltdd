<?php

// Route API dành cho mobile app người thuê; Laravel tự thêm tiền tố /api.

use App\Http\Controllers\ApiApp\AuthController;
use App\Http\Controllers\ApiApp\CommunityPostController;
use App\Http\Controllers\ApiApp\InvoicePaymentController;
use App\Http\Controllers\ApiApp\LeaseRequestController;
use App\Http\Controllers\ApiApp\OverviewController;
use App\Http\Controllers\ApiApp\ParcelRequestController;
use App\Http\Controllers\ApiApp\PushTokenController;
use App\Http\Controllers\ApiApp\RepairController;
use App\Http\Controllers\ApiApp\TenantResidentProfileController;
use App\Http\Middleware\ApiApp\EnsureTenantAccess;
use Illuminate\Support\Facades\Route;

// Public token-scoped endpoints to display uploaded community & repair photos inside app & admin.
Route::get('/v1/community-images/{token}', [CommunityPostController::class, 'showImage'])
    ->where('token', '[A-Za-z0-9]+')
    ->middleware('throttle:180,1')
    ->name('api.v1.community-images.show');
Route::get('/v1/repair-images/{token}', [RepairController::class, 'showImage'])
    ->where('token', '[A-Za-z0-9]+')
    ->middleware('throttle:180,1')
    ->name('api.v1.repair-images.show');
Route::get('/v1/resident-cccd/{token}', [TenantResidentProfileController::class, 'showCccdImage'])
    ->where('token', '[A-Za-z0-9]+')
    ->middleware('throttle:180,1')
    ->name('api.v1.resident-cccd.show');

// MoMo Payment Gateway callbacks (IPN server-to-server & redirect return page).
Route::post('/v1/payments/momo/ipn', [InvoicePaymentController::class, 'momoIpn'])
    ->middleware('throttle:60,1')
    ->name('api.v1.payments.momo.ipn');
Route::get('/v1/payments/momo/return', [InvoicePaymentController::class, 'momoReturn'])
    ->middleware('throttle:60,1')
    ->name('api.v1.payments.momo.return');

// Versioned tenant API. Login issues a Sanctum token for tenant app access.
Route::prefix('v1/tenant')->name('api.v1.tenant.')->group(function (): void {
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:tenant-login')->name('auth.login');

    // All tenant resources require both a valid Sanctum token and an active tenant account.
    Route::middleware(['auth:sanctum', EnsureTenantAccess::class, 'throttle:tenant-api'])->group(function (): void {
        // Home payload: leases, monthly invoices, alerts, repair history, and community feeds.
        Route::get('/overview', [OverviewController::class, 'show'])->name('overview');

        Route::middleware('abilities:tenant:write')->group(function (): void {
            // Session lifecycle.
            Route::post('/logout', [AuthController::class, 'logout'])->name('auth.logout');
            Route::post('/password', [AuthController::class, 'changePassword'])
                ->middleware('throttle:tenant-password')->name('auth.password');
            Route::post('/push-tokens', [PushTokenController::class, 'store'])
                ->middleware('throttle:tenant-write')->name('push-tokens.store');
            Route::delete('/push-tokens', [PushTokenController::class, 'destroy'])
                ->middleware('throttle:tenant-write')->name('push-tokens.destroy');

            // Tenant support: in-app rent payment (manual & MoMo Gateway v2), maintenance reports, and lease requests.
            Route::post('/invoices/{invoice}/pay', [InvoicePaymentController::class, 'pay'])
                ->middleware('throttle:tenant-write')->whereNumber('invoice')->name('invoices.pay');
            Route::post('/invoices/{invoice}/momo/create', [InvoicePaymentController::class, 'createMomo'])
                ->middleware('throttle:tenant-write')->whereNumber('invoice')->name('invoices.momo.create');
            Route::post('/invoices/{invoice}/momo/query', [InvoicePaymentController::class, 'queryMomo'])
                ->middleware('throttle:tenant-momo-query')->whereNumber('invoice')->name('invoices.momo.query');
            Route::post('/repairs', [RepairController::class, 'store'])
                ->middleware('throttle:tenant-write')->name('repairs.store');
            Route::post('/residence-profiles', [TenantResidentProfileController::class, 'store'])
                ->middleware('throttle:tenant-residence')->name('residence-profiles.store');
            Route::post('/lease-requests', [LeaseRequestController::class, 'store'])
                ->middleware('throttle:tenant-write')->name('lease-requests.store');

            // Neighbor support: parcel hand-off requests.
            Route::prefix('parcels')->name('parcels.')->group(function (): void {
                Route::post('/', [ParcelRequestController::class, 'store'])
                    ->middleware('throttle:tenant-parcel-create')->name('store');
                Route::post('/{parcel}/claim', [ParcelRequestController::class, 'claim'])
                    ->middleware('throttle:tenant-write')->whereNumber('parcel')->name('claim');
                Route::post('/{parcel}/complete', [ParcelRequestController::class, 'complete'])
                    ->middleware('throttle:tenant-write')->whereNumber('parcel')->name('complete');
                Route::post('/{parcel}/cancel', [ParcelRequestController::class, 'cancel'])
                    ->middleware('throttle:tenant-write')->whereNumber('parcel')->name('cancel');
            });

            // Community: group-buy, marketplace, roommate, and sublease posts.
            Route::prefix('community-posts')->name('community-posts.')->group(function (): void {
                Route::post('/', [CommunityPostController::class, 'store'])
                    ->middleware('throttle:tenant-post-create')->name('store');
                Route::put('/{post}', [CommunityPostController::class, 'update'])
                    ->middleware('throttle:tenant-write')->whereNumber('post')->name('update');
                Route::post('/{post}/join', [CommunityPostController::class, 'join'])
                    ->middleware('throttle:tenant-write')->whereNumber('post')->name('join');
                Route::post('/{post}/close', [CommunityPostController::class, 'close'])
                    ->middleware('throttle:tenant-write')->whereNumber('post')->name('close');
                Route::post('/{post}/comments', [CommunityPostController::class, 'comment'])
                    ->middleware('throttle:tenant-comment')->whereNumber('post')->name('comments.store');
                Route::put('/{post}/comments/{comment}', [CommunityPostController::class, 'updateComment'])
                    ->middleware('throttle:tenant-comment')->whereNumber('post')->whereNumber('comment')->name('comments.update');
                Route::delete('/{post}/comments/{comment}', [CommunityPostController::class, 'deleteComment'])
                    ->middleware('throttle:tenant-comment')->whereNumber('post')->whereNumber('comment')->name('comments.destroy');
            });
        });
    });
});
