<?php

namespace App\Http\Controllers\Api\V1\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Create tenant maintenance reports. */
class RepairController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate(['lease_id' => 'required|integer', 'title' => 'required|string|max:120', 'description' => 'required|string|max:1000']);
        DB::transaction(function () use ($user, $data): void {
            $lease = DB::table('rental_leases')->where('tenant_user_id', $user->id)
                ->whereDate('starts_on', '<=', today())->whereDate('ends_on', '>=', today())
                ->lockForUpdate()->find($data['lease_id']);
            abort_unless($lease, 404);
            DB::table('rental_repairs')->insert($data + ['tenant_id' => $user->id, 'created_at' => now(), 'updated_at' => now()]);
        });

        return response()->json(['message' => 'Đã gửi báo hỏng.'], 201);
    }
}
