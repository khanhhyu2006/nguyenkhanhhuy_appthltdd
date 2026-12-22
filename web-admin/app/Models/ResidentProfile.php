<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Model đại diện hồ sơ CCCD & khai báo tạm trú của cư dân trong bảng rental_resident_profiles. */
class ResidentProfile extends Model
{
    protected $table = 'rental_resident_profiles';

    protected $fillable = [
        'owner_id', 'lease_id', 'full_name', 'role_type', 'phone',
        'cccd_number', 'cccd_issued_on', 'cccd_issued_place',
        'residence_status', 'residence_expires_on', 'note',
    ];

    protected function casts(): array
    {
        return [
            'cccd_issued_on' => 'date',
            'residence_expires_on' => 'date',
        ];
    }

    /** Chủ trọ quản lý hồ sơ cư dân này. */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** Hợp đồng thuê gắn với cư dân này. */
    public function lease(): BelongsTo
    {
        return $this->belongsTo(Lease::class, 'lease_id');
    }
}
