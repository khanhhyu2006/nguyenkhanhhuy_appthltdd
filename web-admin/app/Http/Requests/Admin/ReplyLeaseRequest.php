<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ReplyLeaseRequest extends FormRequest
{
    /** Quyền admin được kiểm tra trước ở middleware quản trị. */
    public function authorize(): bool
    {
        return true;
    }

    /** Kiểm tra phản hồi chấp nhận/từ chối và nội dung trả lời của chủ trọ. */
    public function rules(): array
    {
        return [
            'status' => ['required', 'in:accepted,declined'],
            'owner_reply' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
