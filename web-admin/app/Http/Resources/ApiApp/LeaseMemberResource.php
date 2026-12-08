<?php

namespace App\Http\Resources\ApiApp;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LeaseMemberResource extends JsonResource
{
    /** Chỉ cung cấp tên và ngày vào ở; email/điện thoại không công khai trong app. */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'full_name' => $this->full_name,
            'joined_on' => $this->joined_on?->toDateString(),
            'is_current_user' => (int) $this->user_id === (int) $request->user()?->id,
        ];
    }
}
