<?php

namespace App\Http\Controllers\Api\V1\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Builds the tenant home payload: rooms, invoices, alerts, and community feeds. */
class OverviewController extends Controller
{
    public function show(Request $request): array
    {
        $user = $request->user();
        $leases = DB::table('rental_leases as l')->join('rental_rooms as r', 'r.id', '=', 'l.room_id')
            ->where('l.tenant_user_id', $user->id)->orderByDesc('l.starts_on')
            ->get(['l.id', 'l.starts_on', 'l.ends_on', 'l.deposit', 'r.building', 'r.code',
                'r.wifi_name', 'r.wifi_password', 'r.emergency_contact_name', 'r.emergency_phone',
                'r.fire_safety_notes', 'r.house_rules']);

        $invoiceQuery = DB::table('rental_invoices')->whereIn('lease_id', $leases->pluck('id'))
            ->select(['id', 'lease_id', 'period', 'due_on', 'rent', 'electricity', 'water', 'electricity_cost', 'water_cost', 'service_cost', 'paid_at'])
            ->selectRaw('rent + electricity_cost + water_cost + service_cost as total');
        $invoices = (clone $invoiceQuery)->orderByDesc('period')->orderByDesc('id')->paginate(20);
        $latest = (clone $invoiceQuery)->orderByDesc('period')->orderByDesc('id')->first();
        $alerts = (clone $invoiceQuery)->whereNull('paid_at')
            ->where('due_on', '<=', today()->addDays(7)->toDateString())->orderBy('due_on')->limit(50)->get();

        $repairs = DB::table('rental_repairs')->where('tenant_id', $user->id)->whereIn('lease_id', $leases->pluck('id'))
            ->latest('id')->limit(50)->get();
        $leaseRequests = DB::table('rental_lease_requests')->where('tenant_id', $user->id)->whereIn('lease_id', $leases->pluck('id'))
            ->latest('id')->limit(30)->get();
        $usageAlerts = $this->usageAlerts($invoiceQuery, $latest);
        [$communityPosts, $parcelRequests] = $this->communityFeeds($user->id);

        return [
            'name' => $user->full_name,
            'user_id' => $user->id,
            'today' => today()->toDateString(),
            'leases' => $leases,
            'invoices' => $invoices,
            'latest_invoice' => $latest,
            'alerts' => $alerts,
            'repairs' => $repairs,
            'lease_requests' => $leaseRequests,
            'usage_alerts' => $usageAlerts,
            'community_posts' => $communityPosts,
            'parcel_requests' => $parcelRequests,
        ];
    }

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

        foreach (['electricity' => 'Điện', 'water' => 'Nước'] as $column => $label) {
            $average = $previous->avg($column);
            if ($average > 0 && $latest->{$column} > $average * 1.35) {
                $alerts[] = ['label' => $label, 'percent' => (int) round(($latest->{$column} / $average - 1) * 100)];
            }
        }

        return $alerts;
    }

    /**
     * Return only feeds for buildings where the tenant has a current lease.
     *
     * @return array{0: Collection<int, object>, 1: Collection<int, object>}
     */
    private function communityFeeds(int $tenantId): array
    {
        $memberships = DB::table('rental_leases as l')->join('rental_rooms as r', 'r.id', '=', 'l.room_id')
            ->where('l.tenant_user_id', $tenantId)->whereDate('l.starts_on', '<=', today())->whereDate('l.ends_on', '>=', today())
            ->get(['l.id as lease_id', 'r.owner_id', 'r.building']);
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
                ->get(['p.id', 'p.kind', 'p.title', 'p.body', 'p.price', 'p.status', 'p.moderation_note', 'p.author_id',
                    'r.rent as room_rent', 'r.electricity_rate', 'r.water_rate', 'p.created_at', 'mine.id as joined_membership_id',
                    DB::raw('COALESCE(member_counts.participants_count, 0) as participants_count')])
                ->map(function ($post) {
                    $post->joined_by_me = $post->joined_membership_id !== null;

                    return $post;
                });
            $communityPosts = $communityPosts->merge($posts);

            $parcels = DB::table('rental_parcel_requests as p')->where('p.owner_id', $group->owner_id)
                ->where('p.building', $group->building)->whereIn('p.status', ['open', 'claimed'])
                ->orderByDesc('p.id')->limit(100)
                ->get(['p.id', 'p.description', 'p.status', 'p.author_id', 'p.helper_id', 'p.created_at']);
            $parcelRequests = $parcelRequests->merge($parcels);
        }

        return [$communityPosts->unique('id')->values(), $parcelRequests->unique('id')->values()];
    }
}
