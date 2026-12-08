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
        'electricity_cost', 'water_cost', 'service_cost', 'paid_at',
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
}
