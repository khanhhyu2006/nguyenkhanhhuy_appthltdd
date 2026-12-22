<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Token nhận thông báo đẩy Expo của từng thiết bị người thuê. */
class PushToken extends Model
{
    protected $table = 'rental_push_tokens';

    protected $fillable = ['user_id', 'token', 'platform', 'device_name', 'last_seen_at'];

    protected function casts(): array
    {
        return [
            'last_seen_at' => 'datetime',
        ];
    }

    /** Tài khoản người thuê sở hữu token thiết bị này. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
