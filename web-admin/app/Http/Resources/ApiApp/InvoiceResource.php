<?php

namespace App\Http\Resources\ApiApp;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceResource extends JsonResource
{
    /** Định dạng hóa đơn, chỉ xuất các trường đang được app hiển thị và tổng tiền. */
    public function toArray(Request $request): array
    {
        $isPaid = $this->paid_at !== null;
        $isPendingConfirmation = ! $isPaid && $this->paid_by_user_id !== null && $this->payment_method !== null;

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
            'deposit_offset_amount' => (int) ($this->deposit_offset_amount ?? 0),
            'gross_total' => (int) ($this->gross_total ?? ($this->rent + $this->electricity_cost + $this->water_cost + $this->service_cost)),
            'paid_at' => $this->paid_at,
            'payment_status' => $isPaid ? 'paid' : ($isPendingConfirmation ? 'pending_confirmation' : (substr((string) $this->due_on, 0, 10) < today()->toDateString() ? 'overdue' : 'unpaid')),
            'payment_method' => $this->payment_method ?? null,
            'payment_reference' => $this->payment_reference ?? null,
            'payment_note' => $this->payment_note ?? null,
            'paid_by_user_id' => $this->paid_by_user_id ?? null,
            'total' => $this->total,
        ];
    }
}
