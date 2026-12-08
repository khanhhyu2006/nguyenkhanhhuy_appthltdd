<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ModerateCommunityPostRequest extends FormRequest
{
    /** Quyền admin được kiểm tra trước ở middleware quản trị. */
    public function authorize(): bool
    {
        return true;
    }

    /** Kiểm tra trạng thái duyệt và ghi chú của chủ trọ. */
    public function rules(): array
    {
        return [
            'status' => ['required', 'in:active,rejected'],
            'moderation_note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
