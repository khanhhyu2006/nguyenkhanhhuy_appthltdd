<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Model đại diện lời nhờ nhận hàng trong bảng rental_parcel_requests. */
class ParcelRequest extends Model
{
    protected $table = 'rental_parcel_requests';

    protected $fillable = [
        'owner_id', 'building', 'lease_id', 'author_id', 'description', 'status',
        'helper_id', 'claimed_at', 'completed_at',
    ];

    protected function casts(): array
    {
        return ['claimed_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    /** Chủ trọ quản lý dãy trọ phát sinh yêu cầu. */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** Hợp đồng dùng để xác định dãy trọ. */
    public function lease(): BelongsTo
    {
        return $this->belongsTo(Lease::class, 'lease_id');
    }

    /** Người thuê gửi yêu cầu nhờ nhận hàng. */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /** Người hàng xóm đã nhận lời hỗ trợ, nếu có. */
    public function helper(): BelongsTo
    {
        return $this->belongsTo(User::class, 'helper_id');
    }
}
