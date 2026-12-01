<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['full_name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'totp_secret'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasApiTokens;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    // Khai báo cách Laravel chuyển kiểu một số trường tài khoản.
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'totp_secret' => 'encrypted',
        ];
    }

    // Kiểm tra vai trò quản trị cấp cao.
    public function isSuperAdmin(): bool
    {
        return $this->isActiveAdministrator() && ($this->admin_level ?? 'super') === 'super';
    }

    // Kiểm tra tài khoản quản trị còn hoạt động.
    public function isActiveAdministrator(): bool
    {
        return $this->role === 'admin' && (bool) $this->is_active;
    }
}
