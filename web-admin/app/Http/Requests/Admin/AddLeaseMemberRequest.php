<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class AddLeaseMemberRequest extends FormRequest
{
    /** Quyền admin được kiểm tra trước ở middleware quản trị. */
    public function authorize(): bool
    {
        return true;
    }

    /** Kiểm tra thông tin người ở ghép trước khi gắn vào hợp đồng. */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:191'],
            'password' => ['nullable', 'string', 'min:8', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[+0-9() .-]*$/'],
            'joined_on' => ['required', 'date_format:Y-m-d'],
        ];
    }
}
