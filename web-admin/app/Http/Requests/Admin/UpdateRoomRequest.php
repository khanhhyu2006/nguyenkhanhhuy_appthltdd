<?php

namespace App\Http\Requests\Admin;

use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Kiểm tra dữ liệu phòng khi sửa, bỏ qua chính phòng đang cập nhật khi so mã trùng. */
    public function rules(): array
    {
        $roomId = $this->route('room');

        return [
            'building' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:50', Rule::unique('rental_rooms', 'code')->ignore($roomId)->where(
                fn (Builder $query) => $query->where('owner_id', $this->user()->id)
                    ->where('building', $this->input('building')),
            )],
            'rent' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'electricity_rate' => ['required', 'integer', 'min:0', 'max:1000000'],
            'water_rate' => ['required', 'integer', 'min:0', 'max:1000000'],
        ];
    }
}
