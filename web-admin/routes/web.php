<?php

use App\Http\Controllers\Admin\CatalogController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DatasetController;
use App\Http\Controllers\Admin\OperationsController;
use App\Http\Controllers\Admin\RecordController;
use App\Http\Controllers\Admin\SubscriptionController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Customer\ReminderController;
use App\Http\Middleware\EnsureAdministrator;
use App\Http\Middleware\EnsureCustomer;
use Illuminate\Support\Facades\Route;

// Các route đăng nhập tạo phiên trước khi truy cập phần được bảo vệ.
Route::get('/login', [LoginController::class, 'loginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:6,1');
Route::get('/login/verify', [\App\Http\Controllers\Auth\AdminSecurityController::class, 'challenge'])->name('admin.challenge');
Route::post('/login/verify', [\App\Http\Controllers\Auth\AdminSecurityController::class, 'verify'])->middleware('throttle:6,1');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::get('/customer/login', [LoginController::class, 'customerLoginForm'])->name('customer.login');
Route::post('/customer/login', [LoginController::class, 'customerLogin'])->middleware('throttle:6,1');
Route::middleware(EnsureCustomer::class)->prefix('customer')->group(function (): void {
    Route::post('/subscriptions', [SubscriptionController::class, 'submit'])->middleware('throttle:10,1')->name('customer.subscription.submit');
    Route::post('/invoices', [\App\Http\Controllers\Customer\InvoiceController::class, 'submit'])->middleware('throttle:10,1')->name('customer.invoice');
    Route::get('/reminders', [ReminderController::class, 'index'])->name('customer.reminders');
    Route::patch('/subscriptions/{subscription}/reminder', [ReminderController::class, 'update'])->name('customer.reminders.update');
});

// Các route trong nhóm này yêu cầu quyền quản trị BillTrack.
Route::middleware(EnsureAdministrator::class)->group(function (): void {
    Route::post('/operations/token', [\App\Http\Controllers\Auth\AdminSecurityController::class, 'token'])->name('operations.token');
    Route::get('/settings/branding', [\App\Http\Controllers\Admin\BrandSettingsController::class, 'edit'])->name('settings.branding');
    Route::patch('/settings/branding', [\App\Http\Controllers\Admin\BrandSettingsController::class, 'update'])->name('settings.branding.update');
    Route::get('/settings', [\App\Http\Controllers\Admin\SystemController::class, 'index'])->name('settings');
    Route::post('/settings/retry', [\App\Http\Controllers\Admin\SystemController::class, 'retry'])->name('settings.retry');
    Route::post('/settings/rates', [\App\Http\Controllers\Admin\SystemController::class, 'rates'])->name('settings.rates');
    Route::post('/users/{user}/alias', [\App\Http\Controllers\Admin\SystemController::class, 'alias'])->name('settings.alias');
    Route::get('/operations', [OperationsController::class, 'index'])->name('operations');
    Route::post('/operations/alerts', [OperationsController::class, 'alert'])->name('operations.alert');
    Route::post('/operations/tips/{tip?}', [OperationsController::class, 'saveTip'])->name('operations.tip');
    Route::post('/operations/messages', [OperationsController::class, 'messages'])->name('operations.messages');
    Route::get('/operations/backup', [OperationsController::class, 'export'])->name('operations.export');
    Route::post('/operations/backup', [OperationsController::class, 'import'])->name('operations.import');
    Route::get('/users/{user}', [RecordController::class, 'user'])->name('record.user');
    Route::post('/users/{user}/toggle', [RecordController::class, 'toggleUser'])->name('record.user.toggle');
    Route::post('/users/{user}/support', [RecordController::class, 'openCase'])->name('record.case.open');
    Route::post('/support/{case}/close', [RecordController::class, 'closeCase'])->name('record.case.close');
    Route::get('/users/{user}/subscriptions/create', [SubscriptionController::class, 'create'])->name('subscription.create');
    Route::post('/users/{user}/subscriptions', [SubscriptionController::class, 'store'])->name('subscription.store');
    Route::get('/subscriptions/{subscription}/edit', [SubscriptionController::class, 'edit'])->name('subscription.edit');
    Route::patch('/subscriptions/{subscription}', [SubscriptionController::class, 'update'])->name('subscription.update');
    Route::get('/subscriptions/{subscription}', [RecordController::class, 'subscription'])->name('record.subscription');
    Route::post('/subscriptions/{subscription}/approve', [SubscriptionController::class, 'approve'])->name('subscription.approve');
    Route::post('/subscriptions/{subscription}/cancel', [RecordController::class, 'cancel'])->name('record.subscription.cancel');
    Route::patch('/subscriptions/{subscription}/reminder', [RecordController::class, 'updateReminder'])->name('record.subscription.reminder');
    Route::post('/subscriptions/{subscription}/remind', [RecordController::class, 'remind'])->name('record.subscription.remind');
    Route::post('/subscriptions/{subscription}/split', [RecordController::class, 'split'])->name('record.subscription.split');
    Route::post('/group-splits/{split}/paid', [RecordController::class, 'paid'])->name('record.split.paid');
    Route::get('/ingestion-logs/{log}/image', [RecordController::class, 'image'])->name('record.ingestion.image');
    Route::get('/ingestion-logs/{log}', [RecordController::class, 'ingestion'])->name('record.ingestion');
    Route::post('/ingestion-logs/{log}/review', [RecordController::class, 'review'])->name('record.ingestion.review');
    Route::get('/', [DashboardController::class, 'index'])->name('overview');
    Route::get('/data/{section}', [DatasetController::class, 'index'])
        ->whereIn('section', array_keys(config('admin-data')))->name('dataset');
    Route::get('/{section}', [CatalogController::class, 'index'])
        ->whereIn('section', array_keys(config('admin')))->name('catalog');
    Route::post('/{section}', [CatalogController::class, 'save'])
        ->whereIn('section', array_keys(config('admin')))->name('catalog.save');
    Route::get('/{section}/create', [CatalogController::class, 'create'])
        ->whereIn('section', array_keys(config('admin')))->name('catalog.create');
    Route::get('/{section}/{id}', [CatalogController::class, 'show'])
        ->whereIn('section', ['templates', 'categories'])->whereNumber('id')->name('catalog.show');
    Route::get('/{section}/{id}/edit', [CatalogController::class, 'edit'])
        ->whereIn('section', array_keys(config('admin')))->whereNumber('id')->name('catalog.edit');
    Route::patch('/{section}/{id}', [CatalogController::class, 'save'])
        ->whereIn('section', array_keys(config('admin')))->whereNumber('id')->name('catalog.update');
    Route::delete('/{section}/{id}', [CatalogController::class, 'delete'])
        ->whereIn('section', array_keys(config('admin')))->whereNumber('id')->name('catalog.delete');
});
