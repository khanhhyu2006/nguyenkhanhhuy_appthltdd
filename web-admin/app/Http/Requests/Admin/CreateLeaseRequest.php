<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class CreateLeaseRequest extends FormRequest
{
    /** Quyền admin được kiểm tra trước ở middleware quản trị. */
    public function authorize(): bool
    {
        return true;
    }

    /** Kiểm tra phòng, tên người thuê, thời hạn hợp đồng và tiền cọc. */
    public function rules(): array
    {
        return [
            'room_id' => ['required', 'integer'],
            'tenant' => ['required', 'string', 'max:150'],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'term_months' => ['nullable', 'in:3,6,12,custom'],
            'deposit' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'allow_last_month_offset' => ['nullable', 'boolean'],
            'move_out_notice_days' => ['nullable', 'integer', 'min:1', 'max:180'],
            'auto_offset_overdue' => ['nullable', 'boolean'],
            'overdue_offset_days' => ['nullable', 'integer', 'min:1', 'max:90'],
            'tenant_email' => ['nullable', 'email', 'max:191'],
            'tenant_password' => ['nullable', 'string', 'min:8', 'max:100'],
        ];
    }
}
