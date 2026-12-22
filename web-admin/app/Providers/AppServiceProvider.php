<?php

namespace App\Providers;

use App\Models\CommunityPost;
use App\Models\Invoice;
use App\Models\LeaseRequest;
use App\Models\Repair;
use App\Models\ResidentProfile;
use Illuminate\Foundation\Console\ServeCommand;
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
