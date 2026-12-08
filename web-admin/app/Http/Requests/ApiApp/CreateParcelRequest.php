<?php

namespace App\Http\Requests\ApiApp;

use Illuminate\Foundation\Http\FormRequest;

class CreateParcelRequest extends FormRequest
{
    /** Token người thuê được xác thực bởi middleware API trước khi vào request này. */
    public function authorize(): bool
    {
        return true;
    }

    /** Kiểm tra hợp đồng và phần mô tả lời nhờ nhận hàng. */
    public function rules(): array
    {
        return [
            'lease_id' => ['required', 'integer'],
            'description' => ['required', 'string', 'max:240'],
        ];
    }
}
