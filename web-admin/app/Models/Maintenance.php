<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Model đại diện lịch bảo trì trong bảng rental_maintenance. */
class Maintenance extends Model
{
    protected $table = 'rental_maintenance';

    protected $fillable = ['room_id', 'description', 'scheduled_on', 'cost', 'completed_at'];

    protected function casts(): array
    {
        return ['scheduled_on' => 'date', 'completed_at' => 'datetime'];
    }

    /** Phòng được lên lịch bảo trì. */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id');
    }
}
