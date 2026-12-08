<?php

namespace App\Http\Requests\ApiApp;

use Illuminate\Foundation\Http\FormRequest;

class CreateLeaseChangeRequest extends FormRequest
{
    /** Token người thuê được xác thực bởi middleware API trước khi vào request này. */
    public function authorize(): bool
    {
        return true;
    }

    /** Kiểm tra loại yêu cầu gia hạn/trả phòng, ngày đề xuất và ghi chú. */
    public function rules(): array
    {
        return [
            'lease_id' => ['required', 'integer'],
            'request_type' => ['required', 'in:renew,move_out'],
            'requested_date' => ['required', 'date_format:Y-m-d', 'after:today'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
