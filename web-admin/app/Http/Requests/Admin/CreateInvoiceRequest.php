<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class CreateInvoiceRequest extends FormRequest
{
    /** Quyền admin được kiểm tra trước ở middleware quản trị. */
    public function authorize(): bool
    {
        return true;
    }

    /** Kiểm tra kỳ hóa đơn, hạn thanh toán, chỉ số điện nước và phí dịch vụ. */
    public function rules(): array
    {
        return [
            'lease_id' => ['required', 'integer'],
            'period' => ['required', 'date_format:Y-m'],
            'due_on' => ['required', 'date_format:Y-m-d'],
            'electricity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'water' => ['required', 'integer', 'min:0', 'max:1000000'],
            'service_cost' => ['required', 'integer', 'min:0', 'max:1000000000'],
        ];
    }
}
