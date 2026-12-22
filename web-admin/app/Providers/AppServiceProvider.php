<?php

namespace App\Providers;

use App\Models\CommunityPost;
use App\Models\Invoice;
use App\Models\LeaseRequest;
use App\Models\Repair;
use App\Models\ResidentProfile;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;

class AppServiceProvider extends ServiceProvider
{
    /** Đăng ký các dịch vụ dùng chung vào bộ chứa phụ thuộc của Laravel. */
    public function register(): void {}

    /** Khởi tạo cấu hình dùng chung và chia sẻ số liệu tồn đọng cho giao diện quản trị. */
    public function boot(): void
    {
        ServeCommand::$passthroughVariables = array_values(array_unique([
            ...ServeCommand::$passthroughVariables,
            'TEMP',
            'TMP',
            'TMPDIR',
        ]));

        RateLimiter::for('tenant-login', fn (Request $request): Limit => Limit::perMinute(6)->by(strtolower((string) $request->input('email')).'|'.$request->ip()));
        RateLimiter::for('tenant-api', fn (Request $request): Limit => Limit::perMinute(120)->by('api:'.($request->user()?->id ?: $request->ip())));
        RateLimiter::for('tenant-password', fn (Request $request): Limit => Limit::perMinute(6)->by('pwd:'.($request->user()?->id ?: $request->ip())));
        RateLimiter::for('tenant-residence', fn (Request $request): Limit => Limit::perMinute(5)->by('res:'.($request->user()?->id ?: $request->ip())));
        RateLimiter::for('tenant-post-create', fn (Request $request): Limit => Limit::perMinute(8)->by('post:'.($request->user()?->id ?: $request->ip())));
        RateLimiter::for('tenant-parcel-create', fn (Request $request): Limit => Limit::perMinute(8)->by('parcel:'.($request->user()?->id ?: $request->ip())));
        RateLimiter::for('tenant-write', fn (Request $request): Limit => Limit::perMinute(10)->by('write:'.($request->user()?->id ?: $request->ip())));
        RateLimiter::for('tenant-momo-query', fn (Request $request): Limit => Limit::perMinute(15)->by('momoq:'.($request->user()?->id ?: $request->ip())));
        RateLimiter::for('tenant-comment', fn (Request $request): Limit => Limit::perMinute(20)->by('cmt:'.($request->user()?->id ?: $request->ip())));

        View::composer(['admin.shell', 'admin.partials.subtabs', 'admin.overview.index'], function (ViewInstance $view): void {
            $user = auth()->user();
            if (! $user || $user->role !== 'admin') {
                return;
            }

            $cached = request()->attributes->get('admin_counts');
            if (is_array($cached)) {
                $view->with('adminCounts', $cached);

                return;
            }

            $ownerId = (int) $user->id;
            $today = today()->toDateString();

            $unpaidQuery = Invoice::query()
                ->whereNull('paid_at')
                ->whereHas('lease.room', fn ($query) => $query->where('owner_id', $ownerId));

            $counts = [
                'unpaid_invoices' => (clone $unpaidQuery)->count(),
                'overdue_invoices' => (clone $unpaidQuery)->whereDate('due_on', '<', $today)->count(),
                'pending_repairs' => Repair::query()
                    ->whereIn('status', ['submitted', 'accepted'])
                    ->whereHas('lease.room', fn ($query) => $query->where('owner_id', $ownerId))
                    ->count(),
                'pending_requests' => LeaseRequest::query()
                    ->where('status', 'pending')
                    ->whereHas('lease.room', fn ($query) => $query->where('owner_id', $ownerId))
                    ->count(),
                'pending_community' => CommunityPost::query()
                    ->where('owner_id', $ownerId)
                    ->where('status', 'pending')
                    ->count(),
                'pending_residents' => ResidentProfile::query()
                    ->where('owner_id', $ownerId)
                    ->where('residence_status', '!=', 'declared')
                    ->count(),
            ];

            request()->attributes->set('admin_counts', $counts);
            $view->with('adminCounts', $counts);
        });
    }
}
