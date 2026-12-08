<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Model đại diện yêu cầu gia hạn hoặc trả phòng trong rental_lease_requests. */
class LeaseRequest extends Model
{
    protected $table = 'rental_lease_requests';

    protected $fillable = [
        'lease_id', 'tenant_id', 'request_type', 'requested_date', 'note', 'status', 'owner_reply',
    ];

    protected function casts(): array
    {
        return ['requested_date' => 'date'];
    }

    /** Hợp đồng người thuê đang gửi yêu cầu. */
    public function lease(): BelongsTo
    {
        return $this->belongsTo(Lease::class, 'lease_id');
    }

    /** Tài khoản người thuê đã gửi yêu cầu. */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tenant_id');
    }
}
