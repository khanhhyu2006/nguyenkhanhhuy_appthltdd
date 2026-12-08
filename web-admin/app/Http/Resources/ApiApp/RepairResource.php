<?php

namespace App\Http\Resources\ApiApp;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RepairResource extends JsonResource
{
    /** Định dạng báo hỏng của người thuê và trạng thái xử lý. */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'lease_id' => $this->lease_id,
            'tenant_id' => $this->tenant_id,
            'title' => $this->title,
            'description' => $this->description,
            'preferred_date' => $this->preferred_date instanceof \DateTimeInterface ? $this->preferred_date->format('Y-m-d') : $this->preferred_date,
            'preferred_time_slot' => $this->preferred_time_slot ?? null,
            'status' => $this->status,
            'created_at' => $this->created_at,
        ];
    }
}
