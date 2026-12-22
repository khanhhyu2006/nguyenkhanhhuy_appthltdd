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
            'rent' => (int) ($this->room?->rent ?? 0),
            'electricity_rate' => (int) ($this->room?->electricity_rate ?? 0),
            'water_rate' => (int) ($this->room?->water_rate ?? 0),
            'wifi_name' => $this->wifi_name ?? $this->room?->wifi_name,
            'wifi_password' => $this->wifi_password ?? $this->room?->wifi_password,
            'emergency_contact_name' => $this->emergency_contact_name ?? $this->room?->emergency_contact_name,
            'emergency_phone' => $this->emergency_phone ?? $this->room?->emergency_phone,
            'fire_safety_notes' => $this->fire_safety_notes ?? $this->room?->fire_safety_notes,
            'house_rules' => $this->house_rules ?? $this->room?->house_rules,
            'assets' => collect($this->room?->assets ?? [])->map(fn ($asset): array => [
                'id' => $asset->id,
                'name' => $asset->name,
                'quantity' => (int) $asset->quantity,
                'condition' => $asset->condition,
                'estimated_value' => (int) $asset->estimated_value,
                'note' => $asset->note,
            ])->values()->all(),
            'resident_profiles' => collect($this->residentProfiles ?? [])->map(function ($profile) use ($request): array {
                $isMine = $profile->tenant_user_id !== null && (int) $profile->tenant_user_id === (int) $request->user()?->id;

                return [
                    'id' => $profile->id,
                    'full_name' => $profile->full_name,
                    'role_type' => $profile->role_type,
                    'is_mine' => $isMine,
                    'date_of_birth' => $isMine ? $this->dateValue($profile->date_of_birth) : null,
                    'gender' => $isMine ? $profile->gender : null,
                    'phone' => $isMine ? $profile->phone : null,
                    'permanent_address' => $isMine ? $profile->permanent_address : null,
                    'cccd_number' => $isMine ? $profile->cccd_number : null,
                    'cccd_issued_on' => $isMine ? $this->dateValue($profile->cccd_issued_on) : null,
                    'cccd_issued_place' => $isMine ? $profile->cccd_issued_place : null,
                    'cccd_front_url' => $isMine && $profile->cccd_front_token ? '/api/v1/resident-cccd/'.$profile->cccd_front_token : null,
                    'cccd_back_url' => $isMine && $profile->cccd_back_token ? '/api/v1/resident-cccd/'.$profile->cccd_back_token : null,
                    'cccd_masked' => $this->maskCccd((string) $profile->cccd_number),
                    'residence_status' => $profile->residence_status,
                    'residence_expires_on' => $this->dateValue($profile->residence_expires_on),
                    'submitted_at' => $isMine ? $this->dateValue($profile->submitted_at) : null,
                ];
            })->values()->all(),
        ];
    }

    /** Ẩn bớt ký tự giữa của số CCCD, giữ 4 số cuối để người thuê tự đối chiếu an toàn. */
    private function maskCccd(string $number): string
    {
        $clean = trim($number);
        if (strlen($clean) <= 4) {
            return $clean;
        }

        return str_repeat('*', max(4, strlen($clean) - 4)).substr($clean, -4);
    }

    /** Giữ ngày ở dạng YYYY-MM-DD như hợp đồng lưu trong database. */
    private function dateValue(mixed $value): mixed
    {
        return $value instanceof DateTimeInterface ? $value->format('Y-m-d') : $value;
    }
}
