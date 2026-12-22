<?php

namespace App\Http\Controllers\Admin\Rental;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdvanceRepairRequest;
use App\Http\Requests\Admin\CompleteMaintenanceRequest;
use App\Http\Requests\Admin\ScheduleMaintenanceRequest;
use App\Http\Requests\Admin\UpdateMaintenanceRequest;
use App\Models\Maintenance;
use App\Models\Repair;
use App\Models\Room;
use App\Services\ExpoPushService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Quản lý yêu cầu sửa chữa của người thuê và lịch bảo trì phòng. */
class MaintenanceController extends Controller
{
    public function __construct(private readonly ExpoPushService $push) {}

    /** Chuyển yêu cầu sửa chữa qua các bước tiếp nhận, lên lịch và hoàn tất. */
    public function advanceRepair(AdvanceRepairRequest $request, int $repair): RedirectResponse
    {
        $record = Repair::query()->with('lease.room')->whereHas('lease.room', fn ($query) => $query->where('owner_id', $request->user()->id))
            ->findOrFail($repair);
        $expected = $request->validated('status');
        $next = ['submitted' => 'accepted', 'accepted' => 'scheduled', 'scheduled' => 'completed'][$expected];
        if ($record->status === $expected) {
            $record->status = $next;
            $record->save();

            $statusLabels = [
                'accepted' => 'Chủ trọ đã tiếp nhận',
                'scheduled' => 'Đã hẹn lịch sửa chữa',
                'completed' => 'Đã hoàn tất sửa chữa',
            ];
            $this->push->notifyLeaseTenants(
                $record->lease,
                'Cập nhật sửa chữa · '.$record->lease->room->code,
                sprintf('"%s": %s.', $record->title, $statusLabels[$next] ?? $next),
                ['route' => '/thong-bao', 'type' => 'repair_updated', 'repair_id' => $record->id, 'status' => $next],
            );
        }

        return back()->with('status', 'Đã cập nhật yêu cầu sửa chữa.');
    }

    /** Lập lịch bảo trì cho phòng thuộc quyền quản lý của chủ trọ hiện tại. */
    public function scheduleMaintenance(ScheduleMaintenanceRequest $request): JsonResponse|RedirectResponse
    {
        $data = $request->validated();
        $room = Room::query()->where('owner_id', $request->user()->id)->findOrFail($data['room_id']);
        $room->maintenanceTasks()->create($data);

        return $request->expectsJson() ? response()->json(['message' => 'Đã lưu lịch bảo trì.']) : back()->with('status', 'Đã lưu lịch bảo trì.');
    }

    /** Ghi nhận chi phí và thời điểm hoàn thành một công việc bảo trì. */
    public function finishMaintenance(CompleteMaintenanceRequest $request, int $task): JsonResponse|RedirectResponse
    {
        $cost = $request->validated('cost');
        $record = Maintenance::query()->whereHas('room', fn ($query) => $query->where('owner_id', $request->user()->id))
            ->findOrFail($task);
        if ($record->completed_at === null) {
            $record->cost = $cost;
            $record->completed_at = now();
            $record->save();
        }

        return $request->expectsJson() ? response()->json(['message' => 'Đã ghi nhận bảo trì.']) : back()->with('status', 'Đã ghi nhận bảo trì.');
    }

    /** Sửa mô tả và ngày lịch bảo trì khi công việc chưa hoàn thành. */
    public function updateMaintenance(UpdateMaintenanceRequest $request, int $task): RedirectResponse
    {
        $record = Maintenance::query()->whereHas('room', fn ($query) => $query->where('owner_id', $request->user()->id))
            ->findOrFail($task);
        if ($record->completed_at !== null) {
            return back()->withErrors(['maintenance' => 'Lịch đã hoàn tất nên không thể chỉnh sửa.']);
        }
        $record->fill($request->validated())->save();

        return back()->with('status', 'Đã cập nhật lịch bảo trì.');
    }

    /** Xóa lịch bảo trì chưa hoàn tất. */
    public function deleteMaintenance(Request $request, int $task): RedirectResponse
    {
        $record = Maintenance::query()->whereHas('room', fn ($query) => $query->where('owner_id', $request->user()->id))
            ->findOrFail($task);
        if ($record->completed_at !== null) {
            return back()->withErrors(['maintenance' => 'Không thể xóa lịch đã hoàn tất để giữ lịch sử bảo trì.']);
        }
        $record->delete();

        return redirect()->route('rentals.section', ['section' => 'maintenance'])->with('status', 'Đã xóa lịch bảo trì.');
    }
}
