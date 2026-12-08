<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['full_name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'totp_secret'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    /** Khai báo cách Laravel chuyển kiểu ngày xác minh, mật khẩu và bí mật 2 lớp. */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'totp_secret' => 'encrypted',
        ];
    }

    /** Các phòng do tài khoản này làm chủ. */
    public function ownedRooms(): HasMany
    {
        return $this->hasMany(Room::class, 'owner_id');
    }

    /** Các hợp đồng được liên kết trực tiếp với tài khoản người thuê này. */
    public function tenantLeases(): HasMany
    {
        return $this->hasMany(Lease::class, 'tenant_user_id');
    }

    /** Các hợp đồng mà tài khoản tham gia với vai trò người ở ghép. */
    public function leaseMemberships(): HasMany
    {
        return $this->hasMany(LeaseMember::class, 'user_id');
    }

    /** Các tin cộng đồng do tài khoản này đăng. */
    public function communityPosts(): HasMany
    {
        return $this->hasMany(CommunityPost::class, 'author_id');
    }

    /** Các yêu cầu sửa chữa do tài khoản này gửi. */
    public function repairRequests(): HasMany
    {
        return $this->hasMany(Repair::class, 'tenant_id');
    }

    /** Các yêu cầu gia hạn hoặc trả phòng do tài khoản này gửi. */
    public function leaseRequests(): HasMany
    {
        return $this->hasMany(LeaseRequest::class, 'tenant_id');
    }

    /** Các lượt người dùng này quan tâm tin cộng đồng. */
    public function communityPostMemberships(): HasMany
    {
        return $this->hasMany(CommunityPostMember::class, 'user_id');
    }

    /** Các yêu cầu nhận hàng do người dùng này tạo. */
    public function parcelRequests(): HasMany
    {
        return $this->hasMany(ParcelRequest::class, 'author_id');
    }

    /** Các yêu cầu nhận hàng mà người dùng này đã nhận giúp. */
    public function helpedParcelRequests(): HasMany
    {
        return $this->hasMany(ParcelRequest::class, 'helper_id');
    }

    /** Trả về true nếu đây là quản trị viên đang hoạt động có quyền cao nhất. */
    public function isSuperAdmin(): bool
    {
        return $this->isActiveAdministrator() && ($this->admin_level ?? 'super') === 'super';
    }

    /** Trả về true nếu tài khoản có vai trò admin và chưa bị vô hiệu hóa. */
    public function isActiveAdministrator(): bool
    {
        return $this->role === 'admin' && (bool) $this->is_active;
    }
}
