<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Cấp hoặc liên kết tài khoản ứng dụng cho người thuê / người ở ghép do chủ trọ tạo.
 */
class TenantAccountProvisioner
{
    /**
     * Tìm tài khoản người thuê theo email hoặc tạo tài khoản mới nếu chưa tồn tại.
     *
     * @return array{user: User, created: bool, plain_password: string|null}
     */
    public function findOrCreate(string $email, string $fullName, ?string $plainPassword = null, string $errorField = 'email'): array
    {
        $normalizedEmail = mb_strtolower(trim($email));
        $existing = User::query()->where('email', $normalizedEmail)->first();

        if ($existing) {
            if ($existing->role !== 'user') {
                throw ValidationException::withMessages([
                    $errorField => 'Email này thuộc tài khoản quản trị, không thể cấp cho người thuê.',
                ]);
            }

            if (! $existing->is_active) {
                throw ValidationException::withMessages([
                    $errorField => 'Tài khoản người thuê với email này đang bị khóa.',
                ]);
            }

            return [
                'user' => $existing,
                'created' => false,
                'plain_password' => null,
            ];
        }

        $passwordToUse = filled($plainPassword) ? $plainPassword : $this->generatePassword();

        $user = new User;
        $user->full_name = trim($fullName);
        $user->email = $normalizedEmail;
        $user->password = $passwordToUse;
        $user->role = 'user';
        $user->is_active = true;
        $user->save();

        return [
            'user' => $user,
            'created' => true,
            'plain_password' => $passwordToUse,
        ];
    }

    /** Sinh mật khẩu ngẫu nhiên an toàn khi chủ trọ không nhập mật khẩu thủ công. */
    private function generatePassword(): string
    {
        return Str::password(12, true, true, false, false);
    }
}
