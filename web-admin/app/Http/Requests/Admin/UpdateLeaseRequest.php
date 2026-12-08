<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateLeaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Kiểm tra thông tin hợp đồng khi admin chỉnh sửa. */
    public function rules(): array
    {
        return [
            'room_id' => ['required', 'integer'],
            'tenant' => ['required', 'string', 'max:150'],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'deposit' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'allow_last_month_offset' => ['nullable', 'boolean'],
            'move_out_notice_days' => ['nullable', 'integer', 'min:1', 'max:180'],
            'auto_offset_overdue' => ['nullable', 'boolean'],
            'overdue_offset_days' => ['nullable', 'integer', 'min:1', 'max:90'],
        ];
    }
}
