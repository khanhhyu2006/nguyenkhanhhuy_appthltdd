<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class BatchInvoiceRequest extends FormRequest
{
    /** Quyền admin được kiểm tra trước ở middleware quản trị. */
    public function authorize(): bool
    {
        return true;
    }

    /** Kiểm tra kỳ hóa đơn, hạn thanh toán và danh sách chỉ số điện nước theo từng hợp đồng. */
    public function rules(): array
    {
        return [
            'period' => ['required', 'date_format:Y-m'],
            'due_on' => ['required', 'date_format:Y-m-d'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.lease_id' => ['required', 'integer'],
            'rows.*.selected' => ['nullable', 'boolean'],
            'rows.*.electricity' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'rows.*.water' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'rows.*.service_cost' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
        ];
    }

    /** Nhãn tiếng Việt cho thông báo lỗi kiểm tra dữ liệu hàng loạt. */
    public function attributes(): array
    {
        return [
            'period' => 'kỳ hóa đơn',
            'due_on' => 'hạn thanh toán',
            'rows' => 'danh sách phòng',
            'rows.*.lease_id' => 'hợp đồng thuê',
            'rows.*.electricity' => 'số điện tiêu thụ',
            'rows.*.water' => 'số nước tiêu thụ',
            'rows.*.service_cost' => 'phí dịch vụ',
        ];
    }

    /** Thông báo lỗi tiếng Việt rõ ràng cho form chốt chỉ số hàng loạt. */
    public function messages(): array
    {
        return [
            'rows.required' => 'Không có phòng nào được gửi để lập phiếu thu.',
            'rows.min' => 'Vui lòng chọn ít nhất một phòng để phát hành phiếu thu.',
        ];
    }
}
