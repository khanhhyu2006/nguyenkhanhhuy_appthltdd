<?php

namespace App\Http\Requests\ApiApp;

use Illuminate\Foundation\Http\FormRequest;

class TenantLoginRequest extends FormRequest
{
    /** API đăng nhập công khai, việc xác thực thông tin tài khoản do controller xử lý. */
    public function authorize(): bool
    {
        return true;
    }

    /** Kiểm tra định dạng email và mật khẩu trước khi dò tài khoản người thuê. */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:191'],
            'password' => ['required', 'string', 'max:72'],
        ];
    }
}
