<?php

namespace App\Http\Controllers\Admin\Rental;

use App\Http\Controllers\Controller;
use App\Models\LeaseMember;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** Tổng hợp dữ liệu và hiển thị từng màn hình quản lý phòng trọ cho chủ trọ. */
    public function index(Request $request, string $section = 'overview'): View
    {
        $titles = [
            'overview' => 'Tổng quan', 'rooms' => 'Quản lý phòng', 'tenants' => 'Người thuê',
            'leases' => 'Hợp đồng thuê', 'invoices' => 'Hóa đơn', 'maintenance' => 'Bảo trì',
            'repairs' => 'Yêu cầu sửa chữa', 'requests' => 'Gia hạn & trả phòng', 'community' => 'Cộng đồng cư dân',
        ];
        abort_unless(array_key_exists($section, $titles), 404);
        $rooms = DB::table('rental_rooms')->where('owner_id', $request->user()->id)->orderBy('building')->orderBy('code')->get();
        $leases = DB::table('rental_leases as l')->leftJoin('users as u', 'u.id', '=', 'l.tenant_user_id')
            ->whereIn('l.room_id', $rooms->pluck('id'))->orderByDesc('l.starts_on')
            ->get(['l.*', 'u.email as tenant_email']);
        $leaseMembers = LeaseMember::query()->whereIn('lease_id', $leases->pluck('id'))
            ->orderBy('joined_on')->get()->groupBy('lease_id');
        $invoices = DB::table('rental_invoices')->whereIn('lease_id', $leases->pluck('id'))
            ->selectRaw('*, rent + electricity_cost + water_cost + service_cost as total')
            ->orderByDesc('period')->orderByDesc('id')->get();
        $collected = $invoices->filter(fn ($row) => $row->paid_at && substr($row->paid_at, 0, 7) === today()->format('Y-m'))->sum('total');

        $maintenance = DB::table('rental_maintenance')->whereIn('room_id', $rooms->pluck('id'))
            ->orderBy('scheduled_on')->get();
        $maintenanceCost = $maintenance->filter(fn ($row) => $row->completed_at
            && substr($row->completed_at, 0, 7) === today()->format('Y-m'))->sum('cost');

        $repairs = DB::table('rental_repairs as repair')->leftJoin('users as tenant_user', 'tenant_user.id', '=', 'repair.tenant_id')
            ->whereIn('repair.lease_id', $leases->pluck('id'))->select('repair.*', 'tenant_user.full_name as tenant_name')
            ->latest('repair.id')->paginate(20);
        $leaseRequests = DB::table('rental_lease_requests as q')->join('rental_leases as l', 'l.id', '=', 'q.lease_id')
            ->join('rental_rooms as r', 'r.id', '=', 'l.room_id')->where('r.owner_id', $request->user()->id)
            ->select('q.*', 'l.tenant', 'r.building', 'r.code')->latest('q.id')->limit(50)->get();
        $communityPosts = DB::table('rental_community_posts as p')->join('rental_leases as l', 'l.id', '=', 'p.lease_id')
            ->join('rental_rooms as r', 'r.id', '=', 'l.room_id')->join('users as u', 'u.id', '=', 'p.author_id')
            ->where('p.owner_id', $request->user()->id)->select('p.*', 'u.full_name as author_name', 'r.code as room_code')
            ->latest('p.id')->limit(100)->get();
        $communityPostImages = DB::table('rental_community_post_images')
            ->whereIn('post_id', $communityPosts->pluck('id'))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->groupBy('post_id');

        return view('admin.rentals', compact('section', 'titles', 'rooms', 'leases', 'leaseMembers', 'invoices', 'collected', 'maintenance', 'maintenanceCost', 'repairs', 'leaseRequests', 'communityPosts', 'communityPostImages'));
    }
}
