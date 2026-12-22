<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Model đại diện tài sản / nội thất bàn giao theo phòng trong rental_room_assets. */
class RoomAsset extends Model
{
    protected $table = 'rental_room_assets';

    protected $fillable = [
        'room_id', 'name', 'quantity', 'condition', 'estimated_value', 'note',
    ];

    /** Phòng trọ sở hữu tài sản này. */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id');
    }
}
