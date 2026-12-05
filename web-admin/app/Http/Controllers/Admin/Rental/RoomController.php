<?php

namespace App\Http\Controllers\Admin\Rental;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Admin actions for room records. */
class RoomController extends Controller
{
    public function room(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'building' => 'required|string|max:100',
            'code' => ['required', 'string', 'max:50', Rule::unique('rental_rooms')->where(
                fn ($query) => $query->where('owner_id', $request->user()->id)->where('building', $request->input('building'))
            )],
            'rent' => 'required|integer|min:0|max:1000000000',
            'electricity_rate' => 'required|integer|min:0|max:1000000',
            'water_rate' => 'required|integer|min:0|max:1000000',
        ]);
        DB::table('rental_rooms')->insert($data + ['owner_id' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);

        return $request->expectsJson() ? response()->json(['message' => 'Đã thêm phòng.']) : back()->with('status', 'Đã thêm phòng.');
    }

    public function updateRoomGuide(Request $request, int $room): RedirectResponse
    {
        $data = $request->validate([
            'wifi_name' => 'nullable|string|max:100',
            'wifi_password' => 'nullable|string|max:150',
            'emergency_contact_name' => 'nullable|string|max:100',
            'emergency_phone' => ['nullable', 'string', 'max:30', 'regex:/^[+0-9() .-]*$/'],
            'fire_safety_notes' => 'nullable|string|max:2000',
            'house_rules' => 'nullable|string|max:3000',
        ]);
        $updated = DB::table('rental_rooms')->where('owner_id', $request->user()->id)->where('id', $room)
            ->update($data + ['updated_at' => now()]);
        abort_unless($updated || DB::table('rental_rooms')->where('owner_id', $request->user()->id)->where('id', $room)->exists(), 404);

        return back()->with('status', 'Đã cập nhật sổ tay và thông tin an toàn của phòng.');
    }
}
