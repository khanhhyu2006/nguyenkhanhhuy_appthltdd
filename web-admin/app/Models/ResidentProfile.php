<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Model đại diện hồ sơ CCCD & khai báo tạm trú của cư dân trong bảng rental_resident_profiles. */
class ResidentProfile extends Model
{
    protected $table = 'rental_resident_profiles';

    protected $fillable = [
        'owner_id', 'lease_id', 'tenant_user_id', 'full_name', 'date_of_birth', 'gender', 'role_type', 'phone', 'permanent_address',
        'cccd_number', 'cccd_issued_on', 'cccd_issued_place',
        'cccd_front_path', 'cccd_front_token', 'cccd_front_mime',
        'cccd_back_path', 'cccd_back_token', 'cccd_back_mime',
        'residence_status', 'residence_expires_on', 'submitted_at', 'note',
    ];

    protected function casts(): array
    {
        return [
            'cccd_issued_on' => 'date',
            'date_of_birth' => 'date',
            'residence_expires_on' => 'date',
            'submitted_at' => 'datetime',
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
