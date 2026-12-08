<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class CompleteMaintenanceRequest extends FormRequest
{
    /** Quyền admin được kiểm tra trước ở middleware quản trị. */
    public function authorize(): bool
    {
        return true;
    }

    /** Kiểm tra chi phí thực tế trước khi đánh dấu lịch bảo trì hoàn tất. */
    public function rules(): array
    {
        return [
            'cost' => ['required', 'integer', 'min:0', 'max:1000000000'],
        ];
    }
}
