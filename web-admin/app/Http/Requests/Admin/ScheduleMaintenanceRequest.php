<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ScheduleMaintenanceRequest extends FormRequest
{
    /** Quyền admin được kiểm tra trước ở middleware quản trị. */
    public function authorize(): bool
    {
        return true;
    }

    /** Kiểm tra phòng, nội dung và ngày cần thực hiện bảo trì. */
    public function rules(): array
    {
        return [
            'room_id' => ['required', 'integer'],
            'description' => ['required', 'string', 'max:255'],
            'scheduled_on' => ['required', 'date_format:Y-m-d'],
        ];
    }
}
