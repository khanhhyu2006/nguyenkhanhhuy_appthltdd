<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    // Khai báo điều kiện kiểm tra dữ liệu đăng nhập.
    public function rules(): array
    {
        return ['email' => 'required|email|max:191', 'password' => 'required|string|max:255'];
    }
}
