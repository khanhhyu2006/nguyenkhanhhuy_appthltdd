<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /** Đăng ký các dịch vụ dùng chung vào bộ chứa phụ thuộc của Laravel. */
    public function register(): void {}

    /** Khởi tạo cấu hình dùng chung khi ứng dụng Laravel khởi động. */
    public function boot(): void {}
}
