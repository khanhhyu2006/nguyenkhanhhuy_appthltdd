<?php

namespace App\Http\Resources\ApiApp;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LeaseRequestResource extends JsonResource
{
    /** Định dạng yêu cầu gia hạn/trả phòng và phản hồi của chủ trọ. */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'lease_id' => $this->lease_id,
            'tenant_id' => $this->tenant_id,
            'request_type' => $this->request_type,
            'requested_date' => $this->requested_date,
            'note' => $this->note,
            'status' => $this->status,
            'owner_reply' => $this->owner_reply,
            'created_at' => $this->created_at,
        ];
    }
}
