<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Model đại diện hợp đồng thuê trong bảng rental_leases. */
class Lease extends Model
{
    protected $table = 'rental_leases';

    protected $fillable = [
        'room_id', 'tenant', 'tenant_user_id', 'starts_on', 'ends_on', 'deposit',
        'deposit_balance', 'allow_last_month_offset', 'move_out_notice_days',
        'auto_offset_overdue', 'overdue_offset_days', 'settled_at', 'settlement_summary',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'allow_last_month_offset' => 'boolean',
            'auto_offset_overdue' => 'boolean',
            'settled_at' => 'datetime',
            'settlement_summary' => 'array',
        ];
    }

    /** Phòng được ghi trong hợp đồng này. */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

    /** Tài khoản người thuê đã liên kết với hợp đồng, nếu có. */
    public function tenantUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tenant_user_id');
    }

    /** Các thành viên ở ghép đã được thêm vào hợp đồng này. */
    public function members(): HasMany
    {
        return $this->hasMany(LeaseMember::class, 'lease_id');
    }

    /** Lọc hợp đồng mà người thuê là người chính hoặc thành viên đang ở ghép. */
    public function scopeAccessibleToTenant(Builder $query, int $tenantUserId): Builder
    {
        return $query->where(function (Builder $query) use ($tenantUserId): void {
            $query->where('tenant_user_id', $tenantUserId)
                ->orWhereHas('members', fn (Builder $members) => $members
                    ->where('user_id', $tenantUserId)
                    ->whereNull('left_on')
                    ->whereDate('joined_on', '<=', today()));
        });
    }

    /** Các phiếu thu phát sinh từ hợp đồng. */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'lease_id');
    }

    /** Các yêu cầu sửa chữa thuộc hợp đồng. */
    public function repairs(): HasMany
    {
        return $this->hasMany(Repair::class, 'lease_id');
    }

    /** Các yêu cầu gia hạn hoặc trả phòng của hợp đồng. */
    public function requests(): HasMany
    {
        return $this->hasMany(LeaseRequest::class, 'lease_id');
    }

    /** Các tin cộng đồng được đăng dựa trên hợp đồng này. */
    public function communityPosts(): HasMany
    {
        return $this->hasMany(CommunityPost::class, 'lease_id');
    }

    /** Sổ cái biến động tiền cọc của hợp đồng. */
    public function depositTransactions(): HasMany
    {
        return $this->hasMany(DepositTransaction::class, 'lease_id')->latest('id');
    }

    /** Hồ sơ CCCD & tạm trú gắn với hợp đồng này. */
    public function residentProfiles(): HasMany
    {
        return $this->hasMany(ResidentProfile::class, 'lease_id')->orderBy('id');
    }
}
