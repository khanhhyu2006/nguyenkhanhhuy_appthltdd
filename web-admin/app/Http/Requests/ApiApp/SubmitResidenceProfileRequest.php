<?php

namespace App\Http\Requests\ApiApp;

use Illuminate\Foundation\Http\FormRequest;

class SubmitResidenceProfileRequest extends FormRequest
{
    /** Token người thuê được xác minh bởi middleware API. */
    public function authorize(): bool
    {
        return true;
    }

    /** Chuẩn hóa ngày định dạng DD/MM/YYYY sang YYYY-MM-DD trước khi kiểm tra. */
    protected function prepareForValidation(): void
    {
        $updates = [];
        foreach (['date_of_birth', 'cccd_issued_on', 'residence_expires_on'] as $field) {
            $value = $this->input($field);
            if (! is_string($value)) {
                continue;
            }
            $trimmed = trim($value);
            if (preg_match('/^(\d{2})[\/-](\d{2})[\/-](\d{4})$/', $trimmed, $m) === 1
                && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
                $updates[$field] = "{$m[3]}-{$m[2]}-{$m[1]}";
            } elseif ($trimmed !== $value) {
                $updates[$field] = $trimmed;
            }
        }

        if ($updates !== []) {
            $this->merge($updates);
        }
    }

    /** Kiểm tra dữ liệu định danh người thuê khai báo tạm trú. */
    public function rules(): array
    {
        return [
            'lease_id' => ['required', 'integer'],
            'full_name' => ['required', 'string', 'max:120'],
            'date_of_birth' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'gender' => ['required', 'in:male,female,other'],
            'phone' => ['required', 'string', 'max:30'],
            'permanent_address' => ['required', 'string', 'max:500'],
            'cccd_number' => ['required', 'string', 'max:30'],
            'cccd_issued_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'cccd_issued_place' => ['required', 'string', 'max:150'],
            'cccd_front_image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'cccd_back_image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'residence_expires_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
        ];
    }

    /** Thông báo lỗi tiếng Việt cho các trường ngày tháng trong hồ sơ tạm trú. */
    public function messages(): array
    {
        return [
            'date_of_birth.required' => 'Vui lòng nhập ngày sinh.',
            'date_of_birth.date_format' => 'Ngày sinh chưa đúng định dạng DD/MM/YYYY.',
            'date_of_birth.before_or_equal' => 'Ngày sinh không được lớn hơn hôm nay.',
            'cccd_issued_on.required' => 'Vui lòng nhập ngày cấp CCCD.',
            'cccd_issued_on.date_format' => 'Ngày cấp CCCD chưa đúng định dạng DD/MM/YYYY.',
            'cccd_issued_on.before_or_equal' => 'Ngày cấp CCCD không được lớn hơn hôm nay.',
            'cccd_front_image.image' => 'Ảnh CCCD mặt trước phải là tệp hình ảnh hợp lệ.',
            'cccd_front_image.mimes' => 'Ảnh CCCD mặt trước chỉ hỗ trợ JPG, PNG hoặc WEBP.',
            'cccd_front_image.max' => 'Ảnh CCCD mặt trước không được vượt quá 5MB.',
            'cccd_back_image.image' => 'Ảnh CCCD mặt sau phải là tệp hình ảnh hợp lệ.',
            'cccd_back_image.mimes' => 'Ảnh CCCD mặt sau chỉ hỗ trợ JPG, PNG hoặc WEBP.',
            'cccd_back_image.max' => 'Ảnh CCCD mặt sau không được vượt quá 5MB.',
            'residence_expires_on.date_format' => 'Ngày dự kiến hết tạm trú chưa đúng định dạng DD/MM/YYYY.',
            'residence_expires_on.after_or_equal' => 'Ngày dự kiến hết tạm trú không được trước hôm nay.',
        ];
    }
}
