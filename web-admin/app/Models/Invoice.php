<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Model đại diện hóa đơn tháng trong bảng rental_invoices. */
class Invoice extends Model
{
    protected $table = 'rental_invoices';

    protected $fillable = [
        'lease_id', 'period', 'due_on', 'electricity', 'water', 'rent',
        'electricity_cost', 'water_cost', 'service_cost', 'deposit_offset_amount', 'paid_at',
        'payment_method', 'payment_reference', 'payment_note', 'paid_by_user_id',
    ];

    protected function casts(): array
    {
        return ['period' => 'date', 'due_on' => 'date', 'paid_at' => 'datetime'];
    }

    /** Hợp đồng phát sinh hóa đơn này. */
    public function lease(): BelongsTo
    {
        return $this->belongsTo(Lease::class, 'lease_id');
    }

    /** Tài khoản người thuê đã thanh toán hóa đơn qua app (nếu có). */
    public function paidBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by_user_id');
    }
}
