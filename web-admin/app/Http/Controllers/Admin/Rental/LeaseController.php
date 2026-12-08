<?php

namespace App\Http\Controllers\Admin\Rental;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CreateLeaseRequest;
use App\Http\Requests\Admin\LinkTenantRequest;
use App\Http\Requests\Admin\UpdateLeaseRequest;
use App\Models\Lease;
use App\Models\Room;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Xử lý tạo hợp đồng thuê và liên kết hợp đồng với tài khoản người thuê. */
class LeaseController extends Controller
{
    /** Tạo hợp đồng nếu phòng thuộc chủ trọ và khoảng thời gian chưa bị trùng. */
    public function lease(CreateLeaseRequest $request): JsonResponse|RedirectResponse
    {
        $data = $request->validated();
        DB::transaction(function () use ($request, $data): void {
            $room = Room::query()->where('owner_id', $request->user()->id)->lockForUpdate()->find($data['room_id']);
            abort_unless($room, 404);
            if (Lease::query()->where('room_id', $room->id)->where('starts_on', '<=', $data['ends_on'])
                ->where('ends_on', '>=', $data['starts_on'])->exists()) {
                throw ValidationException::withMessages(['room_id' => 'Phòng đã có hợp đồng trùng thời gian.']);
            }
            $room->leases()->create($data);
        });

        return $request->expectsJson() ? response()->json(['message' => 'Đã lưu hợp đồng.']) : back()->with('status', 'Đã lưu hợp đồng.');
    }

    /** Gắn hợp đồng với tài khoản người thuê đang hoạt động theo địa chỉ email. */
    public function linkTenant(LinkTenantRequest $request, int $lease): RedirectResponse
    {
        $email = $request->validated('email');
        $record = Lease::query()->whereHas('room', fn ($query) => $query->where('owner_id', $request->user()->id))
            ->findOrFail($lease);
        $tenant = User::query()->where('email', $email)->where('role', 'user')->where('is_active', true)->first();
        if (! $tenant) {
            throw ValidationException::withMessages(['email' => 'Không tìm thấy tài khoản người thuê đang hoạt động.']);
        }
        $record->tenantUser()->associate($tenant);
        $record->save();

        return back()->with('status', 'Đã liên kết tài khoản người thuê.');
    }

    /** Sửa phòng thuê, người đứng tên, thời hạn và tiền cọc của hợp đồng. */
    public function update(UpdateLeaseRequest $request, int $lease): RedirectResponse
    {
        $data = $request->validated();
        $record = Lease::query()->whereHas('room', fn ($query) => $query->where('owner_id', $request->user()->id))
            ->findOrFail($lease);
        $room = Room::query()->where('owner_id', $request->user()->id)->findOrFail($data['room_id']);

        $overlaps = Lease::query()->where('room_id', $room->id)->where('id', '!=', $record->id)
            ->where('starts_on', '<=', $data['ends_on'])->where('ends_on', '>=', $data['starts_on'])->exists();
        if ($overlaps) {
            throw ValidationException::withMessages(['room_id' => 'Phòng đã có hợp đồng trùng thời gian.']);
        }

        $record->fill($data)->save();

        return back()->with('status', 'Đã cập nhật hợp đồng.');
    }

    /** Chỉ xóa hợp đồng chưa phát sinh hóa đơn, thành viên hoặc yêu cầu liên quan. */
    public function destroy(Request $request, int $lease): RedirectResponse
    {
        $record = Lease::query()->whereHas('room', fn ($query) => $query->where('owner_id', $request->user()->id))
            ->findOrFail($lease);
        if ($record->invoices()->exists() || $record->members()->exists() || $record->requests()->exists()
            || $record->repairs()->exists() || $record->communityPosts()->exists()) {
            return back()->withErrors(['lease' => 'Không thể xóa hợp đồng đã có hóa đơn hoặc hoạt động liên quan. Hãy giữ hợp đồng để bảo toàn lịch sử.']);
        }
        $record->delete();

        return redirect()->route('rentals.section', ['section' => 'leases'])->with('status', 'Đã xóa hợp đồng.');
    }
}
