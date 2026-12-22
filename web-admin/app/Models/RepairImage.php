<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Model đại diện hình ảnh hiện trường đính kèm yêu cầu báo hỏng trong bảng rental_repair_images. */
class RepairImage extends Model
{
    protected $table = 'rental_repair_images';

    protected $fillable = [
        'repair_id', 'token', 'path', 'original_name', 'mime_type', 'size', 'sort_order',
    ];

    /** Yêu cầu báo hỏng sở hữu hình ảnh này. */
    public function repair(): BelongsTo
    {
        return $this->belongsTo(Repair::class, 'repair_id');
    }
}
