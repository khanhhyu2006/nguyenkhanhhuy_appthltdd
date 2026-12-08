<?php

namespace App\Http\Requests\ApiApp;

use Illuminate\Foundation\Http\FormRequest;

class CreateCommunityPostRequest extends FormRequest
{
    /** Token người thuê được xác thực bởi middleware API trước khi vào request này. */
    public function authorize(): bool
    {
        return true;
    }

    /** Kiểm tra nội dung tin cộng đồng và loại tin được ứng dụng hỗ trợ. */
    public function rules(): array
    {
        return [
            'lease_id' => ['required', 'integer'],
            'kind' => ['required', 'in:group_buy,market,roommate,sublease'],
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:3000'],
            'price' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'item_condition' => ['nullable', 'in:like_new,good,used,free'],
            'images' => ['nullable', 'array', 'max:4'],
            'images.*' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
