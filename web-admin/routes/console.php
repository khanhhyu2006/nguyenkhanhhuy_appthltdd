<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

// Tạo tài khoản admin hoặc người thuê trực tiếp từ terminal, không in mật khẩu ra màn hình.
Artisan::command('rentals:create-admin {email} {--tenant : Tạo tài khoản người thuê}', function () {
    $email = strtolower(trim($this->argument('email')));
    if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 191) {
        $this->error('Email không hợp lệ.');

        return 1;
    }
    if (DB::table('users')->where('email', $email)->exists()) {
        $this->error('Email đã tồn tại. Hãy dùng địa chỉ khác.');

        return 1;
    }
    $name = trim((string) $this->ask('Họ và tên'));
    $password = $this->secret('Mật khẩu (từ 12 ký tự)');
    $confirmation = $this->secret('Nhập lại mật khẩu');
    if ($name === '' || mb_strlen($name) > 150 || ! is_string($password) ||
        mb_strlen($password) < 12 || strlen($password) > 72 || $password !== $confirmation) {
        $this->error('Tên hoặc mật khẩu không hợp lệ.');

        return 1;
    }
    DB::table('users')->insert([
        'full_name' => $name,
        'email' => $email,
        'password' => Hash::make($password),
        'role' => $this->option('tenant') ? 'user' : 'admin',
        'is_active' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $this->info('Đã tạo tài khoản.');

    return 0;
})->purpose('Tạo tài khoản quản lý phòng trọ');

// Quét toàn bộ hợp đồng bật tự động cấn trừ cọc quá hạn và ghi nhận vào sổ cái tiền cọc.
Artisan::command('rentals:process-deposit-offsets', function (App\Services\DepositLedgerService $service) {
    $leaseIds = DB::table('rental_leases')
        ->where('auto_offset_overdue', true)
        ->where('deposit_balance', '>', 0)
        ->pluck('id')
        ->all();
    $count = $service->processOverdueOffsetsForLeaseIds($leaseIds);
    $this->info("Đã tự động cấn trừ tiền cọc cho {$count} phiếu thu quá hạn.");

    return 0;
})->purpose('Tự động cấn trừ tiền cọc cho các phiếu thu trễ hạn quá quy định');
