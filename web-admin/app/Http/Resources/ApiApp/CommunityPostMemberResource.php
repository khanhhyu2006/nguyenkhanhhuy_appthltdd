<?php

namespace App\Http\Resources\ApiApp;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CommunityPostMemberResource extends JsonResource
{
    /** Định dạng thông tin người thuê đã quan tâm một tin cộng đồng. */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'post_id' => $this->post_id,
            'user_id' => $this->user_id,
            'created_at' => $this->created_at,
        ];
    }
}
