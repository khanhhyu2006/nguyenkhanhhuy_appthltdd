<?php

namespace App\Http\Controllers\Admin\Rental;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CreateRoomRequest;
use App\Http\Requests\Admin\UpdateRoomGuideRequest;
use App\Http\Requests\Admin\UpdateRoomRequest;
use App\Models\Room;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Tạo phòng và cập nhật thông tin hướng dẫn, an toàn cho người thuê. */
class RoomController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    /** Tạo phòng mới kèm giá thuê và đơn giá điện, nước. */
    public function room(CreateRoomRequest $request): JsonResponse|RedirectResponse
    {
        $data = $request->validated();
        $created = Room::create($data + ['owner_id' => $request->user()->id]);
        $this->audit->record(
            $request->user()->id,
            $request->user()->id,
            'room.create',
            'room',
            $created->id,
            sprintf('Thêm phòng %s · %s (giá %s ₫).', $created->building, $created->code, number_format((int) $created->rent, 0, ',', '.')),
        );

        return $request->expectsJson() ? response()->json(['message' => 'Đã thêm phòng.']) : back()->with('status', 'Đã thêm phòng.');
    }

    /** Cập nhật sổ tay phòng gồm Wi-Fi, liên hệ khẩn cấp và quy định sinh hoạt. */
    public function updateRoomGuide(UpdateRoomGuideRequest $request, int $room): RedirectResponse
    {
        $data = $request->validated();
        $record = Room::query()->where('owner_id', $request->user()->id)->findOrFail($room);
        $record->fill($data)->save();

        return back()->with('status', 'Đã cập nhật sổ tay và thông tin an toàn của phòng.');
    }

    /** Cập nhật khu, mã phòng và các mức giá cơ bản. */
    public function update(UpdateRoomRequest $request, int $room): RedirectResponse
    {
        $record = Room::query()->where('owner_id', $request->user()->id)->findOrFail($room);
        $record->fill($request->validated())->save();
        $this->audit->record(
            $request->user()->id,
            $request->user()->id,
            'room.update',
            'room',
            $record->id,
            sprintf('Cập nhật phòng %s · %s (giá %s ₫).', $record->building, $record->code, number_format((int) $record->rent, 0, ',', '.')),
        );

        return back()->with('status', 'Đã cập nhật thông tin phòng.');
    }

    /** Chỉ xóa phòng chưa có hợp đồng hoặc lịch bảo trì để bảo toàn lịch sử thuê. */
    public function destroy(Request $request, int $room): RedirectResponse
    {
        $record = Room::query()->where('owner_id', $request->user()->id)->findOrFail($room);
        if ($record->leases()->exists() || $record->maintenanceTasks()->exists()) {
            return back()->withErrors(['room' => 'Không thể xóa phòng đã có hợp đồng hoặc lịch bảo trì. Hãy giữ phòng để bảo toàn lịch sử.']);
        }
        $summary = sprintf('Xóa phòng %s · %s.', $record->building, $record->code);
        $roomId = $record->id;
        $record->delete();
        $this->audit->record($request->user()->id, $request->user()->id, 'room.delete', 'room', $roomId, $summary);

        return redirect()->route('rentals.section', ['section' => 'rooms'])->with('status', 'Đã xóa phòng.');
    }
}
