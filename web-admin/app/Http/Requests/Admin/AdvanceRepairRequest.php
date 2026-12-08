<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class AdvanceRepairRequest extends FormRequest
{
    /** Quyền admin được kiểm tra trước ở middleware quản trị. */
    public function authorize(): bool
    {
        return true;
    }

    /** Chỉ chấp nhận trạng thái hiện tại có thể chuyển tiếp của phiếu sửa chữa. */
    public function rules(): array
    {
        return [
            'status' => ['required', 'in:submitted,accepted,scheduled'],
        ];
    }
}
