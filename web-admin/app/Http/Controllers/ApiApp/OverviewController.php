<?php

namespace App\Http\Controllers\ApiApp;

use App\Http\Controllers\Controller;
use App\Http\Resources\ApiApp\TenantOverviewResource;
use App\Models\Announcement;
use App\Models\CommunityPostComment;
use App\Models\Lease;
use App\Models\LeaseRequest as LeaseRequestModel;
use App\Models\Repair;
use App\Services\DepositLedgerService;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Tạo dữ liệu tổng hợp cho trang chủ ứng dụng người thuê. */
class OverviewController extends Controller
{
    public function __construct(private readonly DepositLedgerService $depositLedger) {}

    /** Trả về hợp đồng, hóa đơn, cảnh báo, sổ cái cọc, yêu cầu và nội dung cộng đồng của người thuê. */
    public function show(Request $request): array
    {
        $user = $request->user();
        $leaseIds = Lease::query()->accessibleToTenant($user->id)->pluck('id')->all();
        $this->depositLedger->processOverdueOffsetsForLeaseIds($leaseIds);

        $leases = Lease::query()->with(['room.assets', 'tenantUser', 'members.user', 'residentProfiles'])->accessibleToTenant($user->id)
            ->orderByDesc('starts_on')->get();

        $invoiceQuery = DB::table('rental_invoices')->whereIn('lease_id', $leases->pluck('id'))
            ->select(['id', 'lease_id', 'period', 'due_on', 'rent', 'electricity', 'water', 'electricity_cost', 'water_cost', 'service_cost', 'deposit_offset_amount', 'paid_at', 'payment_method', 'payment_reference', 'payment_note', 'paid_by_user_id'])
            ->selectRaw('(rent + electricity_cost + water_cost + service_cost) as gross_total')
            ->selectRaw('CASE WHEN (rent + electricity_cost + water_cost + service_cost) > deposit_offset_amount THEN (rent + electricity_cost + water_cost + service_cost - deposit_offset_amount) ELSE 0 END as total');
        $invoices = (clone $invoiceQuery)->orderByDesc('period')->orderByDesc('id')->paginate(20);
        $latest = (clone $invoiceQuery)->orderByDesc('period')->orderByDesc('id')->first();
        $alerts = (clone $invoiceQuery)->whereNull('paid_at')->whereNull('paid_by_user_id')
            ->where('due_on', '<=', today()->addDays(7)->toDateString())->orderBy('due_on')->limit(50)->get();

        $repairs = Repair::query()->with('images')->where('tenant_id', $user->id)->whereIn('lease_id', $leases->pluck('id'))
            ->latest('id')->limit(50)->get();
        $leaseRequests = LeaseRequestModel::query()->where('tenant_id', $user->id)->whereIn('lease_id', $leases->pluck('id'))
            ->latest('id')->limit(30)->get();
        $depositTransactions = DB::table('rental_deposit_transactions as t')
            ->join('rental_leases as l', 'l.id', '=', 't.lease_id')
            ->join('rental_rooms as r', 'r.id', '=', 'l.room_id')
            ->whereIn('t.lease_id', $leases->pluck('id'))
            ->select('t.*', 'r.code as room_code', 'r.building')
            ->latest('t.id')->limit(50)->get();
        $usageAlerts = $this->usageAlerts($invoiceQuery, $latest);
        [$communityPosts, $parcelRequests] = $this->communityFeeds($user->id);
        $announcements = $this->buildingAnnouncements($leases);

        $overview = [
            'name' => $user->full_name,
            'user_id' => $user->id,
            'today' => today()->toDateString(),
            'leases' => $leases,
            'invoices' => $invoices,
            'latest_invoice' => $latest,
            'alerts' => $alerts,
            'repairs' => $repairs,
            'lease_requests' => $leaseRequests,
            'deposit_transactions' => $depositTransactions,
            'usage_alerts' => $usageAlerts,
            'announcements' => $announcements,
            'community_posts' => $communityPosts,
            'parcel_requests' => $parcelRequests,
        ];

        return (new TenantOverviewResource($overview))->resolve($request);
    }

    /** Cảnh báo điện/nước tăng hơn 35% so với trung bình tối đa ba kỳ trước. */
    private function usageAlerts(Builder $invoiceQuery, ?object $latest): array
    {
        $alerts = [];
        if (! $latest) {
            return $alerts;
        }

        $previous = (clone $invoiceQuery)->where('lease_id', $latest->lease_id)->where('period', '<', $latest->period)
            ->orderByDesc('period')->limit(3)->get();
        if ($previous->count() < 3) {
            return $alerts;
        }

        $metrics = [
            'electricity' => ['label' => 'Điện', 'unit' => 'kWh', 'cost_column' => 'electricity_cost'],
            'water' => ['label' => 'Nước', 'unit' => 'm³', 'cost_column' => 'water_cost'],
        ];

        foreach ($metrics as $column => $meta) {
            $average = $previous->avg($column);
            if ($average > 0 && $latest->{$column} > $average * 1.35) {
                $alerts[] = [
                    'label' => $meta['label'],
                    'unit' => $meta['unit'],
                    'current' => (int) $latest->{$column},
                    'average' => (int) round($average),
                    'cost' => (int) ($latest->{$meta['cost_column']} ?? 0),
                    'period' => substr((string) $latest->period, 0, 7),
                    'percent' => (int) round(($latest->{$column} / $average - 1) * 100),
                ];
            }
        }

        return $alerts;
    }

    /**
     * Lấy tin cộng đồng và nhờ nhận hàng chỉ từ các dãy người thuê đang ở.
     *
     * @return array{0: Collection<int, object>, 1: Collection<int, object>}
     */
    private function communityFeeds(int $tenantId): array
    {
        $memberships = Lease::query()->accessibleToTenant($tenantId)
            ->whereDate('starts_on', '<=', today())->whereDate('ends_on', '>=', today())
            ->with('room')->get()
            ->map(fn (Lease $lease) => (object) [
                'lease_id' => $lease->id,
                'owner_id' => $lease->room->owner_id,
                'building' => $lease->room->building,
            ]);
        $memberCounts = DB::table('rental_community_post_members')->select('post_id')
            ->selectRaw('COUNT(*) as participants_count')->groupBy('post_id');
        $communityPosts = collect();
        $parcelRequests = collect();

        foreach ($memberships->unique(fn ($item) => $item->owner_id.'|'.$item->building) as $group) {
            $posts = DB::table('rental_community_posts as p')->join('users as u', 'u.id', '=', 'p.author_id')
                ->join('rental_leases as l', 'l.id', '=', 'p.lease_id')->join('rental_rooms as r', 'r.id', '=', 'l.room_id')
                ->leftJoin('rental_community_post_members as mine', function ($join) use ($tenantId): void {
                    $join->on('mine.post_id', '=', 'p.id')->where('mine.user_id', '=', $tenantId);
                })
                ->leftJoinSub($memberCounts, 'member_counts', 'member_counts.post_id', '=', 'p.id')
                ->where('p.owner_id', $group->owner_id)->where('p.building', $group->building)
                ->where(fn ($query) => $query->where('p.status', 'active')->orWhere('p.author_id', $tenantId))
                ->orderByDesc('p.id')->limit(100)
                ->get(['p.id', 'p.kind', 'p.title', 'p.body', 'p.price', 'p.item_condition', 'p.status', 'p.moderation_note', 'p.author_id',
                    'r.code as room_code', 'r.rent as room_rent', 'r.electricity_rate', 'r.water_rate', 'p.created_at', 'mine.id as joined_membership_id',
                    DB::raw('COALESCE(member_counts.participants_count, 0) as participants_count')])
                ->map(function ($post) {
                    $post->joined_by_me = $post->joined_membership_id !== null;
                    $post->images = [];
                    $post->comments = [];

                    return $post;
                });
            $communityPosts = $communityPosts->merge($posts);

            $parcels = DB::table('rental_parcel_requests as p')->where('p.owner_id', $group->owner_id)
                ->where('p.building', $group->building)->whereIn('p.status', ['open', 'claimed'])
                ->orderByDesc('p.id')->limit(100)
                ->get(['p.id', 'p.description', 'p.status', 'p.author_id', 'p.helper_id', 'p.created_at']);
            $parcelRequests = $parcelRequests->merge($parcels);
        }

        $uniquePosts = $communityPosts->unique('id')->values();
        if ($uniquePosts->isNotEmpty()) {
            $postIds = $uniquePosts->pluck('id');
            $imagesByPost = DB::table('rental_community_post_images')
                ->whereIn('post_id', $postIds)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(['id', 'post_id', 'token', 'mime_type'])
                ->groupBy('post_id');

            $commentsByPost = CommunityPostComment::query()
                ->join('users', 'users.id', '=', 'rental_community_post_comments.user_id')
                ->whereIn('rental_community_post_comments.post_id', $postIds)
                ->orderBy('rental_community_post_comments.id')
                ->get([
                    'rental_community_post_comments.id',
                    'rental_community_post_comments.post_id',
                    'rental_community_post_comments.user_id',
                    'rental_community_post_comments.body',
                    'rental_community_post_comments.created_at',
                    'rental_community_post_comments.updated_at',
                    'users.full_name as author_name',
                ])
                ->groupBy('post_id');

            $uniquePosts = $uniquePosts->map(function ($post) use ($imagesByPost, $commentsByPost) {
                $post->images = $imagesByPost->get($post->id, collect())->values()->all();
                $post->comments = $commentsByPost->get($post->id, collect())->values()->all();

                return $post;
            });
        }

        return [$uniquePosts, $parcelRequests->unique('id')->values()];
    }

    /** Lấy danh sách thông báo chung từ chủ trọ khớp với dãy trọ đang thuê của người dùng. */
    private function buildingAnnouncements(Collection $leases): Collection
    {
        $today = today()->toDateString();
        $groups = $leases
            ->filter(fn (Lease $lease): bool => $lease->settled_at === null && $lease->starts_on->toDateString() <= $today && $lease->ends_on->toDateString() >= $today && $lease->room !== null)
            ->map(fn (Lease $lease): object => (object) [
                'owner_id' => (int) $lease->room->owner_id,
                'building' => $lease->room->building,
            ])
            ->unique(fn (object $item): string => $item->owner_id.'|'.$item->building);

        if ($groups->isEmpty()) {
            return collect();
        }

        return Announcement::query()
            ->where(function ($outer) use ($groups): void {
                foreach ($groups as $group) {
                    $outer->orWhere(function ($inner) use ($group): void {
                        $inner->where('owner_id', $group->owner_id)
                            ->where(function ($scope) use ($group): void {
                                $scope->whereNull('building')->orWhere('building', $group->building);
                            });
                    });
                }
            })
            ->orderByDesc('is_pinned')
            ->latest('id')
            ->limit(20)
            ->get(['id', 'building', 'title', 'body', 'priority', 'is_pinned', 'created_at']);
    }
}
