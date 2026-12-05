<?php

use App\Http\Controllers\Admin\Rental\CommunityModerationController;
use App\Http\Controllers\Admin\Rental\InvoiceController;
use App\Http\Controllers\Admin\Rental\LeaseController;
use App\Http\Controllers\Admin\Rental\LeaseRequestController;
use App\Http\Controllers\Admin\Rental\MaintenanceController;
use App\Http\Controllers\Admin\Rental\RoomController;
use App\Http\Controllers\Admin\RentalController;
use App\Http\Controllers\Auth\AdminSecurityController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Middleware\EnsureAdministrator;
use Illuminate\Support\Facades\Route;

Route::get('/login', [LoginController::class, 'loginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:6,1');
Route::get('/login/verify', [AdminSecurityController::class, 'challenge'])->name('admin.challenge');
Route::post('/login/verify', [AdminSecurityController::class, 'verify'])->middleware('throttle:6,1');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::get('/', fn () => redirect()->route('rentals.index'))->name('overview');
Route::middleware(EnsureAdministrator::class)->prefix('rentals')->name('rentals.')->group(function (): void {
    // Dashboard and section lists are read through the shared admin portal controller.
    Route::get('/', [RentalController::class, 'index'])->name('index');
    Route::get('/{section}', [RentalController::class, 'index'])
        ->whereIn('section', ['rooms', 'tenants', 'leases', 'invoices', 'maintenance', 'repairs', 'requests', 'community'])
        ->name('section');

    // Rooms and tenant-facing room guide.
    Route::post('/rooms', [RoomController::class, 'room'])->name('room');
    Route::post('/rooms/{room}/guide', [RoomController::class, 'updateRoomGuide'])->whereNumber('room')->name('room.guide');

    // Lease lifecycle and account linkage.
    Route::post('/leases', [LeaseController::class, 'lease'])->name('lease');
    Route::post('/leases/{lease}/tenant', [LeaseController::class, 'linkTenant'])->whereNumber('lease')->name('tenant.link');
    Route::post('/lease-requests/{leaseRequest}/reply', [LeaseRequestController::class, 'replyLeaseRequest'])
        ->whereNumber('leaseRequest')->name('lease-request.reply');

    // Monthly billing and maintenance operations.
    Route::post('/invoices', [InvoiceController::class, 'invoice'])->name('invoice');
    Route::post('/invoices/{invoice}/paid', [InvoiceController::class, 'paid'])->whereNumber('invoice')->name('paid');
    Route::post('/maintenance', [MaintenanceController::class, 'scheduleMaintenance'])->name('maintenance.schedule');
    Route::post('/maintenance/{task}/finish', [MaintenanceController::class, 'finishMaintenance'])->whereNumber('task')->name('maintenance.finish');
    Route::post('/repairs/{repair}/advance', [MaintenanceController::class, 'advanceRepair'])->whereNumber('repair')->name('repair.advance');

    // Moderation for roommate and sublease posts.
    Route::post('/community/{post}/moderate', [CommunityModerationController::class, 'moderateCommunityPost'])
        ->whereNumber('post')->name('community.moderate');
});
