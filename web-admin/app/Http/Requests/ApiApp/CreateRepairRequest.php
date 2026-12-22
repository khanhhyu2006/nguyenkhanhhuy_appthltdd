<?php

namespace App\Http\Requests\ApiApp;

use Illuminate\Foundation\Http\FormRequest;

class CreateRepairRequest extends FormRequest
{
    /** Token người thuê được xác thực bởi middleware API trước khi vào request này. */
    public function authorize(): bool
    {
        return true;
    }

    /** Chuẩn hóa ngày hẹn định dạng DD/MM/YYYY sang YYYY-MM-DD trước khi kiểm tra. */
    protected function prepareForValidation(): void
    {
        $value = $this->input('preferred_date');
        if (! is_string($value)) {
            return;
        }
        $trimmed = trim($value);
        if (preg_match('/^(\d{2})[\/-](\d{2})[\/-](\d{4})$/', $trimmed, $m) === 1
            && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            $this->merge(['preferred_date' => "{$m[3]}-{$m[2]}-{$m[1]}"]);
        } elseif ($trimmed !== $value) {
            $this->merge(['preferred_date' => $trimmed]);
        }
    }

    /** Kiểm tra hợp đồng và mô tả sự cố trước khi tạo yêu cầu sửa chữa. */
    public function rules(): array
    {
        return [
            'lease_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:1000'],
            'preferred_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'preferred_time_slot' => ['nullable', 'string', 'max:40'],
            'images' => ['nullable', 'array', 'max:3'],
            'images.*' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /** Thông báo lỗi tiếng Việt cho ngày hẹn bảo trì. */
    public function messages(): array
    {
        return [
            'preferred_date.date_format' => 'Ngày hẹn chưa đúng định dạng DD/MM/YYYY.',
            'preferred_date.after_or_equal' => 'Ngày hẹn không được trước ngày hôm nay.',
        ];
    }
}
