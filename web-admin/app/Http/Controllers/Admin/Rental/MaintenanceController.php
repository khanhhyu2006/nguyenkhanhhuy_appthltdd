<?php

namespace App\Http\Controllers\Admin\Rental;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Admin actions for maintenance records. */
class MaintenanceController extends Controller
{
    public function advanceRepair(Request $request, int $repair): RedirectResponse
    {
        $leases = DB::table('rental_leases as l')->join('rental_rooms as r', 'r.id', '=', 'l.room_id')
            ->where('r.owner_id', $request->user()->id)->select('l.id');
        $record = DB::table('rental_repairs')->whereIn('lease_id', $leases)->find($repair);
        abort_unless($record, 404);
        $expected = $request->validate(['status' => 'required|in:submitted,accepted,scheduled'])['status'];
        $next = ['submitted' => 'accepted', 'accepted' => 'scheduled', 'scheduled' => 'completed'][$expected];
        DB::table('rental_repairs')->where('id', $repair)->whereIn('lease_id', $leases)->where('status', $expected)
            ->update(['status' => $next, 'updated_at' => now()]);

        return back()->with('status', 'Đã cập nhật yêu cầu sửa chữa.');
    }

    public function scheduleMaintenance(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'room_id' => 'required|integer',
            'description' => 'required|string|max:255',
            'scheduled_on' => 'required|date_format:Y-m-d',
        ]);
        abort_unless(DB::table('rental_rooms')->where('owner_id', $request->user()->id)
            ->where('id', $data['room_id'])->exists(), 404);
        DB::table('rental_maintenance')->insert($data + ['created_at' => now(), 'updated_at' => now()]);

        return $request->expectsJson() ? response()->json(['message' => 'Đã lưu lịch bảo trì.']) : back()->with('status', 'Đã lưu lịch bảo trì.');
    }

    public function finishMaintenance(Request $request, int $task): JsonResponse|RedirectResponse
    {
        $cost = $request->validate(['cost' => 'required|integer|min:0|max:1000000000'])['cost'];
        $rooms = DB::table('rental_rooms')->where('owner_id', $request->user()->id)->select('id');
        $record = DB::table('rental_maintenance')->where('id', $task)->whereIn('room_id', $rooms);
        abort_unless($record->exists(), 404);
        $record->whereNull('completed_at')->update(['cost' => $cost, 'completed_at' => now(), 'updated_at' => now()]);

        return $request->expectsJson() ? response()->json(['message' => 'Đã ghi nhận bảo trì.']) : back()->with('status', 'Đã ghi nhận bảo trì.');
    }
}
