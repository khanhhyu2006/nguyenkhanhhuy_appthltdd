<?php

namespace App\Http\Requests\Admin;

use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateRoomRequest extends FormRequest
{
    /** Quyền admin được kiểm tra trước ở middleware quản trị. */
    public function authorize(): bool
    {
        return true;
    }

    /** Kiểm tra thông tin phòng và đảm bảo mã phòng không trùng trong cùng dãy của chủ trọ. */
    public function rules(): array
    {
        return [
            'building' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:50', Rule::unique('rental_rooms', 'code')->where(
                fn (Builder $query) => $query->where('owner_id', $this->user()->id)
                    ->where('building', $this->input('building')),
            )],
            'rent' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'electricity_rate' => ['required', 'integer', 'min:0', 'max:1000000'],
            'water_rate' => ['required', 'integer', 'min:0', 'max:1000000'],
        ];
    }
}
