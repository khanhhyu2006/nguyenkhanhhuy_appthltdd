<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRoomGuideRequest extends FormRequest
{
    /** Quyền admin được kiểm tra trước ở middleware quản trị. */
    public function authorize(): bool
    {
        return true;
    }

    /** Kiểm tra các trường hướng dẫn, Wi-Fi và thông tin an toàn của phòng. */
    public function rules(): array
    {
        return [
            'wifi_name' => ['nullable', 'string', 'max:100'],
            'wifi_password' => ['nullable', 'string', 'max:150'],
            'emergency_contact_name' => ['nullable', 'string', 'max:100'],
            'emergency_phone' => ['nullable', 'string', 'max:30', 'regex:/^[+0-9() .-]*$/'],
            'fire_safety_notes' => ['nullable', 'string', 'max:2000'],
            'house_rules' => ['nullable', 'string', 'max:3000'],
        ];
    }
}
