<?php

namespace App\Http\Resources\ApiApp;

use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LeaseResource extends JsonResource
{
    /** Định dạng hợp đồng kèm thông tin phòng cần thiết cho app người thuê. */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'starts_on' => $this->dateValue($this->starts_on),
            'ends_on' => $this->dateValue($this->ends_on),
            'deposit' => $this->deposit,
            'deposit_balance' => (int) ($this->deposit_balance ?? $this->deposit),
            'allow_last_month_offset' => (bool) ($this->allow_last_month_offset ?? true),
            'move_out_notice_days' => (int) ($this->move_out_notice_days ?? 30),
            'auto_offset_overdue' => (bool) ($this->auto_offset_overdue ?? false),
            'overdue_offset_days' => (int) ($this->overdue_offset_days ?? 10),
            'primary_tenant_name' => $this->tenantUser?->full_name ?? $this->tenant,
            'is_primary_tenant' => (int) $this->tenant_user_id === (int) $request->user()?->id,
            'members' => LeaseMemberResource::collection($this->members
                ->filter(fn ($member) => $member->left_on === null && $member->joined_on?->lte(today()))
                ->values())->resolve($request),
            'building' => $this->building ?? $this->room?->building,
            'code' => $this->code ?? $this->room?->code,
            'wifi_name' => $this->wifi_name ?? $this->room?->wifi_name,
            'wifi_password' => $this->wifi_password ?? $this->room?->wifi_password,
            'emergency_contact_name' => $this->emergency_contact_name ?? $this->room?->emergency_contact_name,
            'emergency_phone' => $this->emergency_phone ?? $this->room?->emergency_phone,
            'fire_safety_notes' => $this->fire_safety_notes ?? $this->room?->fire_safety_notes,
            'house_rules' => $this->house_rules ?? $this->room?->house_rules,
        ];
    }

    /** Giữ ngày ở dạng YYYY-MM-DD như hợp đồng lưu trong database. */
    private function dateValue(mixed $value): mixed
    {
        return $value instanceof DateTimeInterface ? $value->format('Y-m-d') : $value;
    }
}
