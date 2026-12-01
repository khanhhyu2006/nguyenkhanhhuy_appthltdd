<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IngestionLog;
use App\Models\ServiceTemplate;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    // Tổng hợp số liệu để hiển thị trên trang Tổng quan.
    public function index()
    {

        $subscriptions = Subscription::query()->where('status', 'active')->whereNull('deleted_at');
        $metrics = [
            'Người dùng hoạt động' => User::query()->where('role', 'user')->where('is_active', 1)->count(),
            'Gói đang theo dõi' => (clone $subscriptions)->count(),
            'Mẫu dịch vụ đang mở' => ServiceTemplate::query()->where('is_active', 1)->count(),
            'Hóa đơn đã bóc tách' => IngestionLog::query()->where('status', 'processed')->count(),
        ];
        $monthly = (clone $subscriptions)->selectRaw("COALESCE(SUM(CASE billing_cycle
            WHEN 'weekly' THEN amount_vnd * 52 / 12.0 WHEN 'quarterly' THEN amount_vnd / 3.0
            WHEN 'yearly' THEN amount_vnd / 12.0 ELSE amount_vnd END), 0) as total")->value('total');
        $parserStats = IngestionLog::whereIn('parser', ['regex', 'gemini'])->whereIn('status', ['processed', 'failed', 'needs_review'])
            ->selectRaw("parser, COUNT(*) as total, SUM(CASE WHEN status = 'processed' THEN 1 ELSE 0 END) as succeeded")
            ->groupBy('parser')->get()->keyBy('parser');
        $upcoming = $subscriptions->with('template:id,logo_url')->whereDate('next_billing_date', '>=', today())->orderBy('next_billing_date')->limit(6)->get();
        $rates = DB::table('exchange_rates')->orderByDesc('fetched_at')->limit(4)->get();
        $datasets = config('admin-data') + config('admin');
        $tableCounts = collect($datasets)->map(fn ($config) => DB::table($config['table'])
            ->when($config['exclude_deleted'] ?? false, fn ($query) => $query->whereNull('deleted_at'))->count());
        $topServices = Subscription::whereNull('deleted_at')->where('status', 'active')
            ->selectRaw('MIN(service_name) as service_name, COUNT(*) as total')
            ->groupByRaw('LOWER(TRIM(service_name))')->orderByDesc('total')->limit(5)->get();

        return view('admin.dashboard', compact('metrics', 'upcoming', 'rates', 'tableCounts', 'topServices', 'monthly', 'parserStats'));
    }
}
