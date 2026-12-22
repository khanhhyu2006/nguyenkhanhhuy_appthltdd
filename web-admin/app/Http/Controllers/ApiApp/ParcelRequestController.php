<?php

namespace App\Http\Controllers\ApiApp;

use App\Http\Controllers\Controller;
use App\Http\Requests\ApiApp\CreateParcelRequest;
use App\Models\Lease;
use App\Models\ParcelRequest as ParcelRequestModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Xử lý yêu cầu nhờ nhận hàng trong cùng tòa nhà hoặc dãy trọ. */
class ParcelRequestController extends Controller
{
    /** Tạo yêu cầu nhờ cư dân cùng dãy nhận hộ bưu kiện. */
    public function store(CreateParcelRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();
        $lease = Lease::query()->with('room')->accessibleToTenant($user->id)
            ->whereDate('starts_on', '<=', today())->whereDate('ends_on', '>=', today())->find($data['lease_id']);
        abort_unless($lease, 404);

        $parcelRequest = ParcelRequestModel::create([
            'owner_id' => $lease->room->owner_id, 'building' => $lease->room->building, 'lease_id' => $lease->id,
            'author_id' => $user->id, 'description' => trim($data['description']), 'status' => 'open',
        ]);

        return response()->json(['id' => $parcelRequest->id, 'message' => 'Đã gửi lời nhờ nhận đồ tới cư dân cùng dãy.'], 201);
    }

    /** Cho người cùng dãy xác nhận sẽ nhận hộ bưu kiện đang mở. */
    public function claim(Request $request, int $parcel): array
    {
        $user = $request->user();
        $row = ParcelRequestModel::query()->findOrFail($parcel);
        $isNeighbor = Lease::query()->accessibleToTenant($user->id)
            ->whereDate('starts_on', '<=', today())->whereDate('ends_on', '>=', today())
            ->whereHas('room', fn ($query) => $query->where('owner_id', $row->owner_id)->where('building', $row->building))
            ->exists();
        abort_unless($isNeighbor && $row->author_id !== $user->id, 403);
        $claimed = ParcelRequestModel::query()->whereKey($parcel)->where('status', 'open')
            ->update(['status' => 'claimed', 'helper_id' => $user->id, 'claimed_at' => now()]);
        abort_unless($claimed, 409, 'Một cư dân khác đã nhận hộ hoặc yêu cầu đã đóng.');

        return ['message' => 'Bạn đã xác nhận nhận hộ.'];
    }

    /** Đóng yêu cầu sau khi người nhờ hoặc người nhận xác nhận đã xong. */
    public function complete(Request $request, int $parcel): array
    {
        $user = $request->user();
        DB::transaction(function () use ($user, $parcel): void {
            $record = ParcelRequestModel::query()->where('status', 'claimed')
                ->where(fn ($query) => $query->where('author_id', $user->id)->orWhere('helper_id', $user->id))
                ->lockForUpdate()->find($parcel);
            abort_unless($record, 404);
            $hasCurrentLeaseInBuilding = Lease::query()->accessibleToTenant($user->id)
                ->whereDate('starts_on', '<=', today())->whereDate('ends_on', '>=', today())
                ->whereHas('room', fn ($query) => $query->where('owner_id', $record->owner_id)->where('building', $record->building))
                ->exists();
            abort_unless($hasCurrentLeaseInBuilding, 403);
            $record->status = 'completed';
            $record->completed_at = now();
            $record->save();
        });

        return ['message' => 'Đã đóng yêu cầu nhận đồ.'];
    }

    /** Cho tác giả hủy lời nhờ nhận hộ khi chưa có hàng xóm nào nhận. */
    public function cancel(Request $request, int $parcel): array
    {
        $user = $request->user();
        DB::transaction(function () use ($user, $parcel): void {
            $record = ParcelRequestModel::query()
                ->where('author_id', $user->id)
                ->where('status', 'open')
                ->lockForUpdate()
                ->find($parcel);
            abort_unless($record, 404, 'Không thể hủy lời nhờ này.');
            $record->status = 'cancelled';
            $record->save();
        });

        return ['message' => 'Đã hủy lời nhờ nhận hộ đồ.'];
    }
}
