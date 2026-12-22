<?php

namespace App\Http\Controllers\Admin\Rental;

use App\Http\Controllers\Controller;
use App\Models\LeaseMember;
use App\Models\ResidentProfile;
use App\Services\DepositLedgerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly DepositLedgerService $depositLedger) {}

    /** Tổng hợp dữ liệu và hiển thị từng màn hình quản lý phòng trọ cho chủ trọ. */
    public function index(Request $request, string $section = 'overview'): View
    {
        $ownerId = $request->user()->id;
        $this->depositLedger->processOverdueOffsetsForOwner($ownerId);

        $titles = [
            'overview' => 'Tổng quan', 'rooms' => 'Quản lý phòng', 'tenants' => 'Người thuê',
            'leases' => 'Hợp đồng thuê', 'invoices' => 'Hóa đơn', 'maintenance' => 'Bảo trì',
            'repairs' => 'Yêu cầu sửa chữa', 'requests' => 'Gia hạn & trả phòng', 'community' => 'Cộng đồng cư dân',
            'parcels' => 'Nhờ nhận hàng',
        ];
        abort_unless(array_key_exists($section, $titles), 404);
        $rooms = DB::table('rental_rooms')->where('owner_id', $ownerId)->orderBy('building')->orderBy('code')->get();
        $buildings = $rooms->pluck('building')->unique()->values();
        $leases = DB::table('rental_leases as l')->leftJoin('users as u', 'u.id', '=', 'l.tenant_user_id')
            ->whereIn('l.room_id', $rooms->pluck('id'))->orderByDesc('l.starts_on')
            ->get(['l.*', 'u.email as tenant_email']);
        $today = today()->toDateString();
        $roomNames = $rooms->mapWithKeys(fn ($room) => [$room->id => $room->building.' · '.$room->code]);
        $leaseNames = $leases->mapWithKeys(fn ($lease) => [$lease->id => ($roomNames[$lease->room_id] ?? 'Phòng đã xóa').' · '.$lease->tenant]);
        $occupied = $leases->filter(fn ($lease) => $lease->settled_at === null && $lease->starts_on <= $today && $lease->ends_on >= $today)->keyBy('room_id');
        $leaseMembers = LeaseMember::query()->whereIn('lease_id', $leases->pluck('id'))
            ->orderBy('joined_on')->get()->groupBy('lease_id');
        $invoices = DB::table('rental_invoices')->leftJoin('users as payer', 'payer.id', '=', 'rental_invoices.paid_by_user_id')
            ->whereIn('rental_invoices.lease_id', $leases->pluck('id'))
            ->select('rental_invoices.*', 'payer.full_name as payment_submitter_name')
            ->selectRaw('(rent + electricity_cost + water_cost + service_cost) as gross_total, CASE WHEN (rent + electricity_cost + water_cost + service_cost) > deposit_offset_amount THEN (rent + electricity_cost + water_cost + service_cost - deposit_offset_amount) ELSE 0 END as total')
            ->orderByDesc('period')->orderByDesc('id')->get();
        $collected = $invoices->filter(fn ($row) => $row->paid_at && substr($row->paid_at, 0, 7) === today()->format('Y-m'))->sum('total');
        $unpaidAmount = $invoices->whereNull('paid_at')->sum('total');
        $totalDepositHeld = $leases->filter(fn ($lease) => $lease->settled_at === null)->sum(fn ($lease) => (int) ($lease->deposit_balance ?? $lease->deposit));
        $occupancyRate = $rooms->isNotEmpty() ? (int) round(($occupied->count() / $rooms->count()) * 100) : 0;

        $expiringCutoff = today()->addDays(30)->toDateString();
        $expiringLeases = $leases->filter(
            fn ($lease) => $lease->settled_at === null && $lease->ends_on >= $today && $lease->ends_on <= $expiringCutoff,
        )->sortBy('ends_on')->values();

        $pendingResidencesCount = ResidentProfile::query()
            ->where('owner_id', $ownerId)
            ->where('residence_status', '!=', 'declared')
            ->count();

        $monthlyRaw = collect(range(5, 0))->map(function (int $monthsAgo) use ($invoices): array {
            $month = today()->startOfMonth()->subMonths($monthsAgo)->format('Y-m');
            $inPeriod = $invoices->filter(fn ($row) => substr((string) $row->period, 0, 7) === $month);

            return [
                'month' => $month,
                'label' => substr($month, 5, 2).'/'.substr($month, 2, 2),
                'collected' => (int) $inPeriod->whereNotNull('paid_at')->sum('total'),
                'unpaid' => (int) $inPeriod->whereNull('paid_at')->sum('total'),
            ];
        });
        $maxChartValue = max(1, (int) $monthlyRaw->max(fn (array $item): int => max($item['collected'], $item['unpaid'])));
        $monthlyStats = $monthlyRaw->map(fn (array $item): array => $item + [
            'collected_pct' => (int) round(($item['collected'] / $maxChartValue) * 100),
            'unpaid_pct' => (int) round(($item['unpaid'] / $maxChartValue) * 100),
        ])->all();

        $maintenance = DB::table('rental_maintenance')->whereIn('room_id', $rooms->pluck('id'))
            ->orderBy('scheduled_on')->get();
        $maintenanceCost = $maintenance->filter(fn ($row) => $row->completed_at
            && substr($row->completed_at, 0, 7) === today()->format('Y-m'))->sum('cost');

        $repairs = DB::table('rental_repairs as repair')->leftJoin('users as tenant_user', 'tenant_user.id', '=', 'repair.tenant_id')
            ->whereIn('repair.lease_id', $leases->pluck('id'))->select('repair.*', 'tenant_user.full_name as tenant_name')
            ->latest('repair.id')->paginate(20);
        $leaseRequests = DB::table('rental_lease_requests as q')->join('rental_leases as l', 'l.id', '=', 'q.lease_id')
            ->join('rental_rooms as r', 'r.id', '=', 'l.room_id')->where('r.owner_id', $request->user()->id)
            ->select('q.*', 'l.tenant', 'r.building', 'r.code')->latest('q.id')->paginate(20, ['*'], 'requests_page');
        $communityMemberCounts = DB::table('rental_community_post_members')->select('post_id')
            ->selectRaw('COUNT(*) as participants_count')->groupBy('post_id');
        $communityPosts = DB::table('rental_community_posts as p')->join('rental_leases as l', 'l.id', '=', 'p.lease_id')
            ->join('rental_rooms as r', 'r.id', '=', 'l.room_id')->join('users as u', 'u.id', '=', 'p.author_id')
            ->leftJoinSub($communityMemberCounts, 'members', 'members.post_id', '=', 'p.id')
            ->where('p.owner_id', $request->user()->id)
            ->select('p.*', 'u.full_name as author_name', 'r.code as room_code')
            ->selectRaw('COALESCE(members.participants_count, 0) as participants_count')
            ->latest('p.id')->paginate(20, ['*'], 'community_page');
        $communityPostImages = DB::table('rental_community_post_images')
            ->whereIn('post_id', $communityPosts->pluck('id'))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->groupBy('post_id');
        $parcelRequests = DB::table('rental_parcel_requests as p')
            ->join('rental_leases as l', 'l.id', '=', 'p.lease_id')
            ->join('rental_rooms as r', 'r.id', '=', 'l.room_id')
            ->join('users as author', 'author.id', '=', 'p.author_id')
            ->leftJoin('users as helper', 'helper.id', '=', 'p.helper_id')
            ->where('p.owner_id', $request->user()->id)
            ->select('p.*', 'l.tenant', 'r.code as room_code', 'author.full_name as author_name', 'helper.full_name as helper_name')
            ->latest('p.id')->paginate(20);

        $viewFolders = [
            'overview' => 'overview', 'rooms' => 'rooms', 'tenants' => 'tenants', 'leases' => 'leases',
            'invoices' => 'invoices', 'maintenance' => 'maintenance', 'repairs' => 'repairs',
            'requests' => 'lease-requests', 'community' => 'community-posts', 'parcels' => 'parcel-requests',
        ];

        return view('admin.'.$viewFolders[$section].'.index', compact(
            'section',
            'titles',
            'rooms',
            'buildings',
            'roomNames',
            'leases',
            'leaseNames',
            'occupied',
            'occupancyRate',
            'today',
            'leaseMembers',
            'invoices',
            'collected',
            'unpaidAmount',
            'totalDepositHeld',
            'monthlyStats',
            'expiringLeases',
            'pendingResidencesCount',
            'maintenance',
            'maintenanceCost',
            'repairs',
            'leaseRequests',
            'communityPosts',
            'communityPostImages',
            'parcelRequests',
        ));
    }
}
