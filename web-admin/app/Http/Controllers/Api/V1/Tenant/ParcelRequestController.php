<?php

namespace App\Http\Controllers\Api\V1\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Create, accept, and complete same-building parcel requests. */
class ParcelRequestController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate(['lease_id' => 'required|integer', 'description' => 'required|string|max:240']);
        $lease = DB::table('rental_leases as l')->join('rental_rooms as r', 'r.id', '=', 'l.room_id')
            ->where('l.tenant_user_id', $user->id)->where('l.id', $data['lease_id'])
            ->whereDate('l.starts_on', '<=', today())->whereDate('l.ends_on', '>=', today())
            ->select('l.id', 'r.owner_id', 'r.building')->first();
        abort_unless($lease, 404);

        $id = DB::table('rental_parcel_requests')->insertGetId([
            'owner_id' => $lease->owner_id, 'building' => $lease->building, 'lease_id' => $lease->id,
            'author_id' => $user->id, 'description' => trim($data['description']), 'status' => 'open',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return response()->json(['id' => $id, 'message' => 'Đã gửi lời nhờ nhận đồ tới cư dân cùng dãy.'], 201);
    }

    public function claim(Request $request, int $parcel): array
    {
        $user = $request->user();
        $row = DB::table('rental_parcel_requests')->where('id', $parcel)->first();
        abort_unless($row, 404);
        $isNeighbor = DB::table('rental_leases as l')->join('rental_rooms as r', 'r.id', '=', 'l.room_id')
            ->where('l.tenant_user_id', $user->id)->whereDate('l.starts_on', '<=', today())->whereDate('l.ends_on', '>=', today())
            ->where('r.owner_id', $row->owner_id)->where('r.building', $row->building)->exists();
        abort_unless($isNeighbor && $row->author_id !== $user->id, 403);
        $updated = DB::table('rental_parcel_requests')->where('id', $parcel)->where('status', 'open')
            ->update(['status' => 'claimed', 'helper_id' => $user->id, 'claimed_at' => now(), 'updated_at' => now()]);
        abort_unless($updated, 409, 'Một cư dân khác đã nhận hộ hoặc yêu cầu đã đóng.');

        return ['message' => 'Bạn đã xác nhận nhận hộ.'];
    }

    public function complete(Request $request, int $parcel): array
    {
        $user = $request->user();
        $updated = DB::table('rental_parcel_requests as p')->where('p.id', $parcel)->where('p.status', 'claimed')
            ->where(fn ($query) => $query->where('p.author_id', $user->id)->orWhere('p.helper_id', $user->id))
            ->whereExists(function ($query) use ($user): void {
                $query->selectRaw('1')->from('rental_leases as l')->join('rental_rooms as r', 'r.id', '=', 'l.room_id')
                    ->whereColumn('r.owner_id', 'p.owner_id')->whereColumn('r.building', 'p.building')->where('l.tenant_user_id', $user->id)
                    ->whereDate('l.starts_on', '<=', today())->whereDate('l.ends_on', '>=', today());
            })->update(['p.status' => 'completed', 'p.completed_at' => now(), 'p.updated_at' => now()]);
        abort_unless($updated, 404);

        return ['message' => 'Đã đóng yêu cầu nhận đồ.'];
    }
}
