<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Model đại diện yêu cầu báo hỏng trong bảng rental_repairs. */
class Repair extends Model
{
    protected $table = 'rental_repairs';

    protected $fillable = ['lease_id', 'tenant_id', 'title', 'description', 'preferred_date', 'preferred_time_slot', 'status'];

    protected function casts(): array
    {
        return ['preferred_date' => 'date'];
    }

    /** Hợp đồng liên quan đến yêu cầu báo hỏng. */
    public function lease(): BelongsTo
    {
        return $this->belongsTo(Lease::class, 'lease_id');
    }

    /** Người thuê đã gửi yêu cầu sửa chữa. */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tenant_id');
    }

    /** Hình ảnh hiện trường do người thuê đính kèm. */
    public function images(): HasMany
    {
        return $this->hasMany(RepairImage::class, 'repair_id')->orderBy('sort_order')->orderBy('id');
    }
}
