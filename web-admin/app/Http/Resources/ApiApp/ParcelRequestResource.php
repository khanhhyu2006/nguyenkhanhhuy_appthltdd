<?php

namespace App\Http\Resources\ApiApp;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ParcelRequestResource extends JsonResource
{
    /** Định dạng yêu cầu nhận hàng và thông tin người hỗ trợ. */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'description' => $this->description,
            'status' => $this->status,
            'author_id' => $this->author_id,
            'helper_id' => $this->helper_id,
            'created_at' => $this->created_at,
        ];
    }
}
