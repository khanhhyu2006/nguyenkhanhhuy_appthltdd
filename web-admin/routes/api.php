<?php

// Route API dành cho mobile app người thuê; Laravel tự thêm tiền tố /api.

use App\Http\Controllers\ApiApp\AuthController;
use App\Http\Controllers\ApiApp\CommunityPostController;
use App\Http\Controllers\ApiApp\InvoicePaymentController;
use App\Http\Controllers\ApiApp\LeaseRequestController;
use App\Http\Controllers\ApiApp\OverviewController;
use App\Http\Controllers\ApiApp\ParcelRequestController;
use App\Http\Controllers\ApiApp\RepairController;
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
        ->middleware('throttle:6,1')->name('auth.login');

    // All tenant resources require both a valid Sanctum token and an active tenant account.
    Route::middleware(['auth:sanctum', EnsureTenantAccess::class, 'throttle:120,1'])->group(function (): void {
        // Home payload: leases, monthly invoices, alerts, repair history, and community feeds.
        Route::get('/overview', [OverviewController::class, 'show'])->name('overview');

        Route::middleware('abilities:tenant:write')->group(function (): void {
            // Session lifecycle.
            Route::post('/logout', [AuthController::class, 'logout'])->name('auth.logout');
            Route::post('/password', [AuthController::class, 'changePassword'])
                ->middleware('throttle:6,1')->name('auth.password');

            // Tenant support: in-app rent payment (manual & MoMo Gateway v2), maintenance reports, and lease requests.
            Route::post('/invoices/{invoice}/pay', [InvoicePaymentController::class, 'pay'])
                ->middleware('throttle:10,1')->whereNumber('invoice')->name('invoices.pay');
            Route::post('/invoices/{invoice}/momo/create', [InvoicePaymentController::class, 'createMomo'])
                ->middleware('throttle:10,1')->whereNumber('invoice')->name('invoices.momo.create');
            Route::post('/invoices/{invoice}/momo/query', [InvoicePaymentController::class, 'queryMomo'])
                ->middleware('throttle:15,1')->whereNumber('invoice')->name('invoices.momo.query');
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
                Route::post('/{parcel}/cancel', [ParcelRequestController::class, 'cancel'])
                    ->middleware('throttle:10,1')->whereNumber('parcel')->name('cancel');
            });

            // Community: group-buy, marketplace, roommate, and sublease posts.
            Route::prefix('community-posts')->name('community-posts.')->group(function (): void {
                Route::post('/', [CommunityPostController::class, 'store'])
                    ->middleware('throttle:8,1')->name('store');
                Route::post('/{post}/join', [CommunityPostController::class, 'join'])
                    ->middleware('throttle:10,1')->whereNumber('post')->name('join');
                Route::post('/{post}/close', [CommunityPostController::class, 'close'])
                    ->middleware('throttle:10,1')->whereNumber('post')->name('close');
                Route::post('/{post}/comments', [CommunityPostController::class, 'comment'])
                    ->middleware('throttle:20,1')->whereNumber('post')->name('comments.store');
            });
        });
    });
});
