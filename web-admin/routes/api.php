<?php

use App\Http\Controllers\ServiceLogoController;
use Illuminate\Support\Facades\Route;

// API danh mục trả dữ liệu JSON cho ứng dụng khách.
Route::get('/v1/catalog/logos', [ServiceLogoController::class, 'index'])->middleware('throttle:120,1');

Route::get('/v1/admin/status', function (\Illuminate\Http\Request $request) {
    abort_unless($request->user()->isSuperAdmin() && $request->user()->currentAccessToken() instanceof \Laravel\Sanctum\PersonalAccessToken
        && $request->user()->tokenCan('admin:read'), 403);
    return response()->json(['status' => 'ok']);
})->middleware(['auth:sanctum', 'throttle:60,1']);

Route::post('/v1/inbound/mailgun', [\App\Http\Controllers\Customer\InvoiceController::class, 'mailgun'])->middleware('throttle:60,1');
Route::get('/v1/catalog/templates', [ServiceLogoController::class, 'templates'])->middleware('throttle:120,1');
