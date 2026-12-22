<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Model đại diện phòng trọ trong bảng rental_rooms. */
class Room extends Model
{
    protected $table = 'rental_rooms';

    protected $fillable = [
        'owner_id', 'building', 'code', 'rent', 'electricity_rate', 'water_rate',
        'wifi_name', 'wifi_password', 'emergency_contact_name', 'emergency_phone',
        'fire_safety_notes', 'house_rules',
    ];

    /** Chủ trọ sở hữu phòng này. */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** Các hợp đồng thuê đã lập cho phòng. */
    public function leases(): HasMany
    {
        return $this->hasMany(Lease::class, 'room_id');
    }

    /** Các lịch bảo trì của phòng. */
    public function maintenanceTasks(): HasMany
    {
        return $this->hasMany(Maintenance::class, 'room_id');
    }

    /** Danh sách tài sản, nội thất bàn giao trong phòng. */
    public function assets(): HasMany
    {
        return $this->hasMany(RoomAsset::class, 'room_id')->orderBy('id');
    }
}
