<?php

use App\Services\RenewalReminder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

Artisan::command('billtrack:create-admin {email}', function () {
    $email = strtolower(trim($this->argument('email')));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 191) {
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
    if ($name === '' || mb_strlen($name) > 150 || !is_string($password) ||
        mb_strlen($password) < 12 || strlen($password) > 72 || $password !== $confirmation) {
        $this->error('Tên hoặc mật khẩu không hợp lệ.');
        return 1;
    }
    DB::table('users')->insert([
        'full_name' => $name,
        'email' => $email,
        'password' => Hash::make($password),
        'role' => 'admin',
        'is_active' => 1,
        'ical_token' => Str::random(64),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $this->info('Đã tạo tài khoản quản trị.');
    return 0;
})->purpose('Tạo tài khoản quản trị BillTrack');

Artisan::command('billtrack:remind-renewals', function (RenewalReminder $reminder) {
    $this->info('Đã tạo '.$reminder->generate().' thông báo nhắc hạn.');
})->purpose('Tạo thông báo tự động theo mốc nhắc của từng gói');

// Scheduler quét nhắc gia hạn mỗi 15 phút và tránh chạy chồng lượt.
Schedule::command('billtrack:remind-renewals')->everyFifteenMinutes()->withoutOverlapping();

Artisan::command('billtrack:set-customer-password {email}', function () {
    $user = \App\Models\User::where('role', 'user')->where('email', trim($this->argument('email')))->first();
    if (!$user) {
        $this->error('Không tìm thấy tài khoản khách hàng.');
        return 1;
    }
    $password = $this->secret('Mật khẩu (từ 12 ký tự)');
    $confirmation = $this->secret('Nhập lại mật khẩu');
    if (!is_string($password) || mb_strlen($password) < 12 || strlen($password) > 72 || $password !== $confirmation) {
        $this->error('Mật khẩu không hợp lệ.');
        return 1;
    }
    $user->forceFill(['password' => Hash::make($password)])->save();
    $this->info('Đã cập nhật mật khẩu khách hàng.');
    return 0;
})->purpose('Đặt mật khẩu đăng nhập cho một khách hàng hiện có');

Artisan::command('billtrack:admin-security {email} {--level=} {--enable-2fa}', function (\PragmaRX\Google2FA\Google2FA $totp) {
    $user = \App\Models\User::where('email', $this->argument('email'))->where('role', 'admin')->firstOrFail();
    $level = $this->option('level');
    if ($level !== null && !in_array($level, ['super', 'moderator'], true)) {
        $this->error('Chọn super hoặc moderator.');
        return 1;
    }
    if ($level === 'moderator' && $user->isSuperAdmin() && !\App\Models\User::where('role','admin')->where('is_active',true)
        ->whereKeyNot($user->id)->where(fn ($q) => $q->whereNull('admin_level')->orWhere('admin_level', 'super'))->exists()) {
        $this->error('Cần giữ ít nhất một Super Admin hoạt động.');
        return 1;
    }
    if ($this->option('enable-2fa')) {
        $secret = $totp->generateSecretKey();
        $this->line('Nhập khóa vào ứng dụng xác thực: '.$secret);
        $code = (string) $this->ask('Nhập mã 6 số để xác nhận thiết lập');
        if (!$totp->verifyKey($secret, $code)) {
            $this->error('Không xác minh được mã. Cấu hình chưa thay đổi.');
            return 1;
        }
        $user->forceFill(['totp_secret' => $secret, 'totp_last_step' => 0]);
    }
    if ($level !== null) $user->forceFill(['admin_level' => $level]);
    $user->save();
    $user->tokens()->delete();
    $this->info('Đã lưu cấu hình bảo mật.');
    return 0;
});

Artisan::command('billtrack:sync-rates', function (\App\Services\ExchangeRateSync $sync) {
    $this->info('Đã nạp '.$sync->run().' tỷ giá.');
})->purpose('Đồng bộ tỷ giá tham chiếu');

Schedule::command('billtrack:sync-rates')->dailyAt('08:00')->withoutOverlapping()->when(fn () => config('integrations.exchange_sync'));
