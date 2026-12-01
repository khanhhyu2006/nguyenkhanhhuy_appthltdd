<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminNotice extends Model
{
    protected $table = 'admin_notices';

    // Liên kết thông báo với gói đăng ký tương ứng.
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }
}
