<?php

namespace App\Http\Controllers\ApiApp;

use App\Http\Controllers\Controller;
use App\Http\Requests\ApiApp\CreateRepairRequest;
use App\Models\Lease;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/** Tiếp nhận báo hỏng thiết bị hoặc sự cố phòng từ người thuê. */
class RepairController extends Controller
{
    /** Kiểm tra hợp đồng còn hiệu lực rồi lưu yêu cầu sửa chữa mới. */
    public function store(CreateRepairRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();
        DB::transaction(function () use ($user, $data): void {
            $lease = Lease::query()->accessibleToTenant($user->id)
                ->whereDate('starts_on', '<=', today())->whereDate('ends_on', '>=', today())
                ->lockForUpdate()->find($data['lease_id']);
            abort_unless($lease, 404);
            $lease->repairs()->create($data + ['tenant_id' => $user->id]);
        });

        return response()->json(['message' => 'Đã gửi báo hỏng.'], 201);
    }
}
