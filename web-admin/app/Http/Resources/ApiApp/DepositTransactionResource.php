<?php

namespace App\Http\Resources\ApiApp;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DepositTransactionResource extends JsonResource
{
    /** Định dạng từng dòng biến động trong sổ cái tiền cọc gửi xuống app người thuê. */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'lease_id' => $this->lease_id,
            'invoice_id' => $this->invoice_id,
            'room_code' => $this->room_code ?? null,
            'building' => $this->building ?? null,
            'type' => $this->type,
            'amount' => (int) $this->amount,
            'balance_after' => (int) $this->balance_after,
            'reason' => $this->reason,
            'created_at' => $this->created_at,
        ];
    }
}
