<?php

namespace App\Http\Resources\ApiApp;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceResource extends JsonResource
{
    /** Định dạng hóa đơn, chỉ xuất các trường đang được app hiển thị và tổng tiền. */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'lease_id' => $this->lease_id,
            'period' => $this->period,
            'due_on' => $this->due_on,
            'rent' => $this->rent,
            'electricity' => $this->electricity,
            'water' => $this->water,
            'electricity_cost' => $this->electricity_cost,
            'water_cost' => $this->water_cost,
            'service_cost' => $this->service_cost,
            'paid_at' => $this->paid_at,
            'total' => $this->total,
        ];
    }
}
