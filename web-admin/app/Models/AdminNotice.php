<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminNotice extends Model
{
    protected $table = 'admin_notices';

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }
}
