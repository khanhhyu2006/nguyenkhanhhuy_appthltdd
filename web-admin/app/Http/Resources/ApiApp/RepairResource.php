<?php

namespace App\Http\Resources\ApiApp;

use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RepairResource extends JsonResource
{
    /** Định dạng báo hỏng của người thuê, hình ảnh hiện trường và trạng thái xử lý. */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'lease_id' => $this->lease_id,
            'tenant_id' => $this->tenant_id,
            'title' => $this->title,
            'description' => $this->description,
            'preferred_date' => $this->preferred_date instanceof DateTimeInterface ? $this->preferred_date->format('Y-m-d') : $this->preferred_date,
            'preferred_time_slot' => $this->preferred_time_slot ?? null,
            'status' => $this->status,
            'images' => collect($this->images ?? [])->map(fn (object $img): array => [
                'id' => $img->id,
                'url' => '/api/v1/repair-images/'.$img->token,
                'mime_type' => $img->mime_type,
            ])->values()->all(),
            'created_at' => $this->created_at,
        ];
    }
}
