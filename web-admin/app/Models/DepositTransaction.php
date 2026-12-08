<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Sổ cái ghi nhận mọi biến động cộng/trừ/cấn trừ tiền cọc của hợp đồng thuê. */
class DepositTransaction extends Model
{
    protected $table = 'rental_deposit_transactions';

    protected $fillable = [
        'lease_id',
        'invoice_id',
        'actor_id',
        'type',
        'amount',
        'balance_after',
        'reason',
    ];

    /** Hợp đồng sở hữu giao dịch tiền cọc này. */
    public function lease(): BelongsTo
    {
        return $this->belongsTo(Lease::class, 'lease_id');
    }

    /** Phiếu thu được cấn trừ tiền cọc (nếu có). */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }

    /** Người thực hiện giao dịch (chủ trọ hoặc null nếu hệ thống tự động). */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
