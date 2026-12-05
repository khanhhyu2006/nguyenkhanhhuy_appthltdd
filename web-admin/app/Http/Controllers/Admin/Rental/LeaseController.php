<?php

namespace App\Http\Controllers\Admin\Rental;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Admin actions for lease records. */
class LeaseController extends Controller
{
    public function lease(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'room_id' => 'required|integer',
            'tenant' => 'required|string|max:150',
            'starts_on' => 'required|date_format:Y-m-d',
            'ends_on' => 'required|date_format:Y-m-d|after_or_equal:starts_on',
            'deposit' => 'required|integer|min:0|max:1000000000',
        ]);
        DB::transaction(function () use ($request, $data): void {
            $room = DB::table('rental_rooms')->where('owner_id', $request->user()->id)->lockForUpdate()->find($data['room_id']);
            abort_unless($room, 404);
            if (DB::table('rental_leases')->where('room_id', $room->id)->where('starts_on', '<=', $data['ends_on'])
                ->where('ends_on', '>=', $data['starts_on'])->exists()) {
                throw ValidationException::withMessages(['room_id' => 'Phòng đã có hợp đồng trùng thời gian.']);
            }
            DB::table('rental_leases')->insert($data + ['created_at' => now(), 'updated_at' => now()]);
        });

        return $request->expectsJson() ? response()->json(['message' => 'Đã lưu hợp đồng.']) : back()->with('status', 'Đã lưu hợp đồng.');
    }

    public function linkTenant(Request $request, int $lease): RedirectResponse
    {
        $email = $request->validate(['email' => 'required|email|max:191'])['email'];
        $rooms = DB::table('rental_rooms')->where('owner_id', $request->user()->id)->select('id');
        $record = DB::table('rental_leases')->where('id', $lease)->whereIn('room_id', $rooms);
        abort_unless($record->exists(), 404);
        $tenant = DB::table('users')->where('email', $email)->where('role', 'user')->where('is_active', true)->value('id');
        if (! $tenant) {
            throw ValidationException::withMessages(['email' => 'Không tìm thấy tài khoản người thuê đang hoạt động.']);
        }
        $record->update(['tenant_user_id' => $tenant, 'updated_at' => now()]);

        return back()->with('status', 'Đã liên kết tài khoản người thuê.');
    }
}
