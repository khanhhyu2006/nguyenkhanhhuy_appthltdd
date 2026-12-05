<?php

namespace App\Http\Controllers\Api\V1\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Handle tenant requests to renew or end a lease. */
class LeaseRequestController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'lease_id' => 'required|integer', 'request_type' => 'required|in:renew,move_out',
            'requested_date' => 'required|date_format:Y-m-d|after:today', 'note' => 'nullable|string|max:1000',
        ]);
        DB::transaction(function () use ($user, $data): void {
            $lease = DB::table('rental_leases')->where('tenant_user_id', $user->id)
                ->whereDate('starts_on', '<=', today())->whereDate('ends_on', '>=', today())
                ->lockForUpdate()->find($data['lease_id']);
            abort_unless($lease, 404);
            abort_if(DB::table('rental_lease_requests')->where('lease_id', $lease->id)
                ->where('request_type', $data['request_type'])->where('status', 'pending')->exists(), 409,
                'Bạn đã có yêu cầu cùng loại đang chờ xử lý.');
            DB::table('rental_lease_requests')->insert($data + [
                'tenant_id' => $user->id, 'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
            ]);
        });

        return response()->json(['message' => 'Đã gửi yêu cầu cho chủ trọ.'], 201);
    }
}
