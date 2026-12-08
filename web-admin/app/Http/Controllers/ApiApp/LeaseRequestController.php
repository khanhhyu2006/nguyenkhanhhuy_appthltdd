<?php

namespace App\Http\Controllers\ApiApp;

use App\Http\Controllers\Controller;
use App\Http\Requests\ApiApp\CreateLeaseChangeRequest;
use App\Models\Lease;
use App\Models\LeaseRequest as LeaseRequestModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/** Tiếp nhận yêu cầu gia hạn hợp đồng hoặc báo trả phòng từ người thuê. */
class LeaseRequestController extends Controller
{
    /** Tạo yêu cầu cho hợp đồng còn hiệu lực và ngăn gửi trùng khi đang chờ. */
    public function store(CreateLeaseChangeRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();
        DB::transaction(function () use ($user, $data): void {
            $lease = Lease::query()->accessibleToTenant($user->id)
                ->whereDate('starts_on', '<=', today())->whereDate('ends_on', '>=', today())
                ->lockForUpdate()->find($data['lease_id']);
            abort_unless($lease, 404);
            abort_if(LeaseRequestModel::query()->where('lease_id', $lease->id)
                ->where('request_type', $data['request_type'])->where('status', 'pending')->exists(), 409,
                'Bạn đã có yêu cầu cùng loại đang chờ xử lý.');
            $lease->requests()->create($data + ['tenant_id' => $user->id, 'status' => 'pending']);
        });

        return response()->json(['message' => 'Đã gửi yêu cầu cho chủ trọ.'], 201);
    }
}
