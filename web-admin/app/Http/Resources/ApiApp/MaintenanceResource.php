<?php

namespace App\Http\Resources\ApiApp;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MaintenanceResource extends JsonResource
{
    /** Định dạng một lịch bảo trì của phòng. */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'room_id' => $this->room_id,
            'description' => $this->description,
            'scheduled_on' => $this->scheduled_on,
            'cost' => $this->cost,
            'completed_at' => $this->completed_at,
        ];
    }
}
