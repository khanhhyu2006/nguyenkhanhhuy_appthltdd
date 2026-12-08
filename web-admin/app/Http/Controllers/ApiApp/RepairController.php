<?php

namespace App\Http\Controllers\ApiApp;

use App\Http\Controllers\Controller;
use App\Http\Requests\ApiApp\CreateRepairRequest;
use App\Models\Lease;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/** Tiếp nhận báo hỏng thiết bị hoặc sự cố phòng kèm lịch hẹn giờ có mặt từ người thuê. */
class RepairController extends Controller
{
    /** Kiểm tra hợp đồng còn hiệu lực rồi lưu yêu cầu sửa chữa và khung giờ hẹn (nếu có). */
    public function store(CreateRepairRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();
        $preferredDate = $data['preferred_date'] ?? null;
        $preferredTimeSlot = filled($data['preferred_time_slot'] ?? null) ? trim($data['preferred_time_slot']) : null;

        DB::transaction(function () use ($user, $data, $preferredDate, $preferredTimeSlot): void {
            $lease = Lease::query()->accessibleToTenant($user->id)
                ->whereDate('starts_on', '<=', today())->whereDate('ends_on', '>=', today())
                ->lockForUpdate()->find($data['lease_id']);
            abort_unless($lease, 404);
            $lease->repairs()->create([
                'tenant_id' => $user->id,
                'title' => trim($data['title']),
                'description' => trim($data['description']),
                'preferred_date' => $preferredDate,
                'preferred_time_slot' => $preferredTimeSlot,
            ]);
        });

        $scheduleHint = trim(implode(' · ', array_filter([$preferredDate, $preferredTimeSlot])));
        $message = $scheduleHint !== ''
            ? "Đã gửi báo bảo trì với lịch hẹn có mặt ({$scheduleHint})."
            : 'Đã gửi báo hỏng.';

        return response()->json(['message' => $message], 201);
    }
}
