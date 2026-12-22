<?php

// Route trang web quản trị: đăng nhập admin và giao diện vận hành.

use App\Http\Controllers\Admin\Auth\AdminSecurityController;
use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\Rental\AnnouncementController;
use App\Http\Controllers\Admin\Rental\AuditLogController;
use App\Http\Controllers\Admin\Rental\CommunityModerationController;
use App\Http\Controllers\Admin\Rental\DashboardController;
use App\Http\Controllers\Admin\Rental\DepositController;
use App\Http\Controllers\Admin\Rental\InvoiceController;
use App\Http\Controllers\Admin\Rental\LeaseController;
use App\Http\Controllers\Admin\Rental\LeaseMemberController;
use App\Http\Controllers\Admin\Rental\LeaseRequestController;
use App\Http\Controllers\Admin\Rental\LeaseSettlementController;
use App\Http\Controllers\Admin\Rental\MaintenanceController;
use App\Http\Controllers\Admin\Rental\RecordPageController;
use App\Http\Controllers\Admin\Rental\ReportController;
use App\Http\Controllers\Admin\Rental\ResidentProfileController;
use App\Http\Controllers\Admin\Rental\RoomAssetController;
use App\Http\Controllers\Admin\Rental\RoomController;
use App\Http\Middleware\Admin\EnsureAdministrator;
use Illuminate\Support\Facades\Route;

Route::get('/login', [LoginController::class, 'loginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:6,1');
Route::get('/login/verify', [AdminSecurityController::class, 'challenge'])->name('admin.challenge');
Route::post('/login/verify', [AdminSecurityController::class, 'verify'])->middleware('throttle:6,1');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::get('/', fn () => redirect()->route('rentals.index'))->name('overview');
Route::middleware(EnsureAdministrator::class)->prefix('rentals')->name('rentals.')->group(function (): void {
    // Màn hình thêm mới và hồ sơ chi tiết riêng, tách khỏi các bảng danh sách.
    Route::get('/records/{type}/create', [RecordPageController::class, 'create'])->whereIn('type', ['room', 'lease', 'invoice', 'maintenance'])->name('record.create');
    Route::get('/records/{type}/{record}', [RecordPageController::class, 'show'])->whereIn('type', ['room', 'lease', 'tenant', 'invoice', 'maintenance', 'repair', 'request', 'community', 'parcel'])->whereNumber('record')->name('record.show');
    Route::get('/records/{type}/{record}/edit', [RecordPageController::class, 'edit'])->whereIn('type', ['room', 'lease', 'tenant', 'invoice', 'maintenance', 'repair', 'request', 'community'])->whereNumber('record')->name('record.edit');
    Route::get('/records/{type}/{record}/delete', [RecordPageController::class, 'confirmDelete'])->whereIn('type', ['room', 'lease', 'invoice', 'maintenance'])->whereNumber('record')->name('record.delete.confirm');

    // Dashboard reports, resident CCCD/residence, announcements, and audit logs (single-segment paths listed before /{section}).
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/invoices.csv', [ReportController::class, 'invoicesCsv'])->name('reports.invoices-csv');
    Route::get('/residents', [ResidentProfileController::class, 'index'])->name('residents.index');
    Route::get('/residents/create', [ResidentProfileController::class, 'create'])->name('residents.create');
    Route::post('/residents', [ResidentProfileController::class, 'store'])->name('residents.store');
    Route::get('/residents/{profile}/edit', [ResidentProfileController::class, 'edit'])->whereNumber('profile')->name('residents.edit');
    Route::get('/residents/{profile}/cccd/{side}', [ResidentProfileController::class, 'showCccdImage'])->whereNumber('profile')->whereIn('side', ['front', 'back'])->name('residents.cccd');
    Route::put('/residents/{profile}', [ResidentProfileController::class, 'update'])->whereNumber('profile')->name('residents.update');
    Route::get('/residents/{profile}/delete', [ResidentProfileController::class, 'confirmDelete'])->whereNumber('profile')->name('residents.delete.confirm');
    Route::delete('/residents/{profile}', [ResidentProfileController::class, 'destroy'])->whereNumber('profile')->name('residents.destroy');
    Route::get('/announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
    Route::get('/announcements/create', [AnnouncementController::class, 'create'])->name('announcements.create');
    Route::post('/announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
    Route::get('/announcements/{announcement}/edit', [AnnouncementController::class, 'edit'])->whereNumber('announcement')->name('announcements.edit');
    Route::put('/announcements/{announcement}', [AnnouncementController::class, 'update'])->whereNumber('announcement')->name('announcements.update');
    Route::post('/announcements/{announcement}/pin', [AnnouncementController::class, 'togglePin'])->whereNumber('announcement')->name('announcements.pin');
    Route::get('/announcements/{announcement}/delete', [AnnouncementController::class, 'confirmDelete'])->whereNumber('announcement')->name('announcements.delete.confirm');
    Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy'])->whereNumber('announcement')->name('announcements.destroy');
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

    // Dashboard and section lists are read through the shared admin portal controller.
    Route::get('/', [DashboardController::class, 'index'])->name('index');
    Route::get('/{section}', [DashboardController::class, 'index'])
        ->whereIn('section', ['rooms', 'tenants', 'leases', 'invoices', 'maintenance', 'repairs', 'requests', 'community', 'parcels'])
        ->name('section');

    // Rooms, room inventory, and tenant-facing room guide.
    Route::post('/rooms', [RoomController::class, 'room'])->name('room');
    Route::put('/rooms/{room}', [RoomController::class, 'update'])->whereNumber('room')->name('room.update');
    Route::delete('/rooms/{room}', [RoomController::class, 'destroy'])->whereNumber('room')->name('room.delete');
    Route::post('/rooms/{room}/guide', [RoomController::class, 'updateRoomGuide'])->whereNumber('room')->name('room.guide');
    Route::get('/rooms/{room}/assets/create', [RoomAssetController::class, 'create'])->whereNumber('room')->name('room.assets.create');
    Route::post('/rooms/{room}/assets', [RoomAssetController::class, 'store'])->whereNumber('room')->name('room.assets.store');
    Route::get('/rooms/{room}/assets/{asset}/edit', [RoomAssetController::class, 'edit'])->whereNumber('room')->whereNumber('asset')->name('room.assets.edit');
    Route::put('/rooms/{room}/assets/{asset}', [RoomAssetController::class, 'update'])->whereNumber('room')->whereNumber('asset')->name('room.assets.update');
    Route::get('/rooms/{room}/assets/{asset}/delete', [RoomAssetController::class, 'confirmDelete'])->whereNumber('room')->whereNumber('asset')->name('room.assets.delete.confirm');
    Route::delete('/rooms/{room}/assets/{asset}', [RoomAssetController::class, 'destroy'])->whereNumber('room')->whereNumber('asset')->name('room.assets.destroy');

    // Lease lifecycle, check-out settlement, and account linkage.
    Route::post('/leases', [LeaseController::class, 'lease'])->name('lease');
    Route::put('/leases/{lease}', [LeaseController::class, 'update'])->whereNumber('lease')->name('lease.update');
    Route::delete('/leases/{lease}', [LeaseController::class, 'destroy'])->whereNumber('lease')->name('lease.delete');
    Route::get('/leases/{lease}/checkout', [LeaseSettlementController::class, 'show'])->whereNumber('lease')->name('lease.checkout');
    Route::post('/leases/{lease}/checkout', [LeaseSettlementController::class, 'store'])->whereNumber('lease')->name('lease.checkout.store');
    Route::post('/leases/{lease}/tenant', [LeaseController::class, 'linkTenant'])->whereNumber('lease')->name('tenant.link');
    Route::post('/leases/{lease}/members', [LeaseMemberController::class, 'store'])->whereNumber('lease')->name('lease.member');
    Route::post('/leases/{lease}/members/{member}/leave', [LeaseMemberController::class, 'leave'])
        ->whereNumber('lease')->whereNumber('member')->name('lease.member.leave');
    Route::post('/lease-requests/{leaseRequest}/reply', [LeaseRequestController::class, 'replyLeaseRequest'])
        ->whereNumber('leaseRequest')->name('lease-request.reply');

    // Deposit ledger, manual/last-month offset, and overdue auto-offset runner.
    Route::post('/leases/{lease}/deposit/offset', [DepositController::class, 'offsetInvoice'])
        ->whereNumber('lease')->name('deposit.offset');
    Route::post('/leases/{lease}/deposit/adjust', [DepositController::class, 'adjust'])
        ->whereNumber('lease')->name('deposit.adjust');
    Route::get('/deposits/run-overdue', [DepositController::class, 'runOverdueForm'])->name('deposit.run-overdue.page');
    Route::post('/deposits/run-overdue', [DepositController::class, 'runOverdue'])
        ->name('deposit.run-overdue');

    // Monthly billing and maintenance operations.
    Route::get('/invoices/batch', [InvoiceController::class, 'batchForm'])->name('invoices.batch');
    Route::post('/invoices/batch', [InvoiceController::class, 'storeBatch'])->name('invoices.batch.store');
    Route::get('/invoices/{invoice}/print', [InvoiceController::class, 'print'])->whereNumber('invoice')->name('invoice.print');
    Route::post('/invoices', [InvoiceController::class, 'invoice'])->name('invoice');
    Route::put('/invoices/{invoice}', [InvoiceController::class, 'update'])->whereNumber('invoice')->name('invoice.update');
    Route::delete('/invoices/{invoice}', [InvoiceController::class, 'destroy'])->whereNumber('invoice')->name('invoice.delete');
    Route::post('/invoices/{invoice}/paid', [InvoiceController::class, 'paid'])->whereNumber('invoice')->name('paid');
    Route::post('/maintenance', [MaintenanceController::class, 'scheduleMaintenance'])->name('maintenance.schedule');
    Route::put('/maintenance/{task}', [MaintenanceController::class, 'updateMaintenance'])->whereNumber('task')->name('maintenance.update');
    Route::delete('/maintenance/{task}', [MaintenanceController::class, 'deleteMaintenance'])->whereNumber('task')->name('maintenance.delete');
    Route::post('/maintenance/{task}/finish', [MaintenanceController::class, 'finishMaintenance'])->whereNumber('task')->name('maintenance.finish');
    Route::post('/repairs/{repair}/advance', [MaintenanceController::class, 'advanceRepair'])->whereNumber('repair')->name('repair.advance');

    // Moderation for roommate and sublease posts.
    Route::post('/community/{post}/moderate', [CommunityModerationController::class, 'moderateCommunityPost'])
        ->whereNumber('post')->name('community.moderate');
});
