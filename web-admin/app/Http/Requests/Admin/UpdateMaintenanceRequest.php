<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMaintenanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Kiểm tra nội dung và ngày dự kiến của một lịch bảo trì chưa hoàn thành. */
    public function rules(): array
    {
        return [
            'description' => ['required', 'string', 'max:255'],
            'scheduled_on' => ['required', 'date_format:Y-m-d'],
        ];
    }
}
