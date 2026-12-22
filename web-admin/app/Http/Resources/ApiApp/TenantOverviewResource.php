<?php

namespace App\Http\Resources\ApiApp;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TenantOverviewResource extends JsonResource
{
    /** Định dạng toàn bộ dữ liệu trang chủ, giữ các khóa JSON app đang sử dụng. */
    public function toArray(Request $request): array
    {
        $overview = $this->resource;
        $invoicePage = $overview['invoices']->toArray();
        $invoicePage['data'] = InvoiceResource::collection($overview['invoices']->getCollection())->resolve($request);

        return [
            'name' => $overview['name'],
            'user_id' => $overview['user_id'],
            'today' => $overview['today'],
            'leases' => LeaseResource::collection($overview['leases'])->resolve($request),
            'invoices' => $invoicePage,
            'latest_invoice' => $overview['latest_invoice']
                ? (new InvoiceResource($overview['latest_invoice']))->resolve($request)
                : null,
            'alerts' => InvoiceResource::collection($overview['alerts'])->resolve($request),
            'repairs' => RepairResource::collection($overview['repairs'])->resolve($request),
            'lease_requests' => LeaseRequestResource::collection($overview['lease_requests'])->resolve($request),
            'deposit_transactions' => DepositTransactionResource::collection($overview['deposit_transactions'] ?? [])->resolve($request),
            'usage_alerts' => $overview['usage_alerts'],
            'announcements' => collect($overview['announcements'] ?? [])->map(fn ($item): array => [
                'id' => $item->id,
                'building' => $item->building,
                'title' => $item->title,
                'body' => $item->body,
                'priority' => $item->priority,
                'is_pinned' => (bool) $item->is_pinned,
                'created_at' => $item->created_at?->toIso8601String(),
            ])->values()->all(),
            'community_posts' => CommunityPostResource::collection($overview['community_posts'])->resolve($request),
            'parcel_requests' => ParcelRequestResource::collection($overview['parcel_requests'])->resolve($request),
        ];
    }
}
