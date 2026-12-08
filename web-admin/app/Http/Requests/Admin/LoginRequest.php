<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    /** Quy định email và mật khẩu bắt buộc phải hợp lệ trước khi đăng nhập. */
    public function rules(): array
    {
        return ['email' => 'required|email|max:191', 'password' => 'required|string|max:255'];
    }
}
