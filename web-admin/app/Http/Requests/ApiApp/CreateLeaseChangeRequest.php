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

    /** Chuẩn hóa ngày định dạng DD/MM/YYYY sang YYYY-MM-DD trước khi kiểm tra. */
    protected function prepareForValidation(): void
    {
        $value = $this->input('requested_date');
        if (! is_string($value)) {
            return;
        }
        $trimmed = trim($value);
        if (preg_match('/^(\d{2})[\/-](\d{2})[\/-](\d{4})$/', $trimmed, $m) === 1
            && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            $this->merge(['requested_date' => "{$m[3]}-{$m[2]}-{$m[1]}"]);
        } elseif ($trimmed !== $value) {
            $this->merge(['requested_date' => $trimmed]);
        }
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

    /** Thông báo lỗi tiếng Việt cho ngày đề xuất gia hạn hoặc trả phòng. */
    public function messages(): array
    {
        return [
            'requested_date.required' => 'Vui lòng nhập ngày dự kiến.',
            'requested_date.date_format' => 'Ngày dự kiến chưa đúng định dạng DD/MM/YYYY.',
            'requested_date.after' => 'Ngày dự kiến phải sau ngày hôm nay.',
        ];
    }
}
