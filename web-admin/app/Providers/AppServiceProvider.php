<?php

namespace App\Providers;

use App\Models\BrandSetting;
use App\Support\ServiceLogo;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(BrandSetting::class, fn () => BrandSetting::find(1) ?? new BrandSetting());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Validator::extend('service_logo', fn ($attribute, $value) => ServiceLogo::accepts($value),
            'Logo phải là URL HTTP/HTTPS hoặc đường dẫn hợp lệ trong logos/.');

        View::composer(['layouts.admin', 'auth.login', 'admin.shell', 'customer.reminders', 'admin.operations.branding'],
            fn ($view) => $view->with('branding', app(BrandSetting::class)));
    }
}
