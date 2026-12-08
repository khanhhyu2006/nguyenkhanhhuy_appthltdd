<?php

namespace App\Http\Resources\ApiApp;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoomResource extends JsonResource
{
    /** Chỉ xuất thông tin phòng cần cho màn hình cư dân, gồm hướng dẫn và an toàn. */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'building' => $this->building,
            'code' => $this->code,
            'rent' => $this->rent,
            'electricity_rate' => $this->electricity_rate,
            'water_rate' => $this->water_rate,
            'wifi_name' => $this->wifi_name,
            'wifi_password' => $this->wifi_password,
            'emergency_contact_name' => $this->emergency_contact_name,
            'emergency_phone' => $this->emergency_phone,
            'fire_safety_notes' => $this->fire_safety_notes,
            'house_rules' => $this->house_rules,
        ];
    }
}
