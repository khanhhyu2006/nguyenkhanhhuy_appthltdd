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
}
