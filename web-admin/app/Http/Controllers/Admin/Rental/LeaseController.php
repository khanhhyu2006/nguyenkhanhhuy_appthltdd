<?php

namespace App\Http\Controllers\Admin\Rental;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CreateLeaseRequest;
use App\Http\Requests\Admin\LinkTenantRequest;
use App\Http\Requests\Admin\UpdateLeaseRequest;
use App\Models\Lease;
use App\Models\Room;
use App\Services\DepositLedgerService;
use App\Services\TenantAccountProvisioner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Xử lý tạo hợp đồng thuê và cấp/liên kết tài khoản ứng dụng cho người thuê. */
class LeaseController extends Controller
{
    public function __construct(
        private readonly TenantAccountProvisioner $provisioner,
        private readonly DepositLedgerService $depositLedger,
    ) {}

    /** Tạo hợp đồng mới, thiết lập quy tắc cọc và tự tạo/liên kết tài khoản app nếu nhập email. */
    public function lease(CreateLeaseRequest $request): JsonResponse|RedirectResponse
    {
        $data = $request->validated();
        $data = $this->applySelectedTerm($data);
        $tenantEmail = filled($data['tenant_email'] ?? null) ? trim($data['tenant_email']) : null;
        $tenantPassword = $data['tenant_password'] ?? null;
        $leaseAttributes = Arr::only($data, ['room_id', 'tenant', 'starts_on', 'ends_on', 'deposit']) + [
            'allow_last_month_offset' => array_key_exists('allow_last_month_offset', $data) ? (bool) $data['allow_last_month_offset'] : true,
            'move_out_notice_days' => (int) ($data['move_out_notice_days'] ?? 30),
            'auto_offset_overdue' => (bool) ($data['auto_offset_overdue'] ?? false),
            'overdue_offset_days' => (int) ($data['overdue_offset_days'] ?? 10),
        ];

        $provisioned = DB::transaction(function () use ($request, $leaseAttributes, $tenantEmail, $tenantPassword): ?array {
            $room = Room::query()->where('owner_id', $request->user()->id)->lockForUpdate()->find($leaseAttributes['room_id']);
            abort_unless($room, 404);
            if (Lease::query()->where('room_id', $room->id)->where('starts_on', '<=', $leaseAttributes['ends_on'])
                ->where('ends_on', '>=', $leaseAttributes['starts_on'])->exists()) {
                throw ValidationException::withMessages(['room_id' => 'Phòng đã có hợp đồng trùng thời gian.']);
            }

            $account = $tenantEmail
                ? $this->provisioner->findOrCreate($tenantEmail, $leaseAttributes['tenant'], $tenantPassword, 'tenant_email')
                : null;

            $createdLease = $room->leases()->create($leaseAttributes + [
                'tenant_user_id' => $account ? $account['user']->id : null,
                'deposit_balance' => (int) $leaseAttributes['deposit'],
            ]);
            $this->depositLedger->recordInitialDeposit($createdLease, $request->user()->id);

            return $account;
        });

        $message = 'Đã lưu hợp đồng.';
        if ($provisioned) {
            $message = $provisioned['created']
                ? "Đã lưu hợp đồng và tạo tài khoản app cho người thuê (Email: {$provisioned['user']->email} · Mật khẩu: {$provisioned['plain_password']})."
                : "Đã lưu hợp đồng và liên kết tài khoản người thuê ({$provisioned['user']->email}).";
        }

        return $request->expectsJson()
            ? response()->json(['message' => $message])
            : back()->with('status', $message);
    }

    /** Cấp tài khoản người thuê mới (nếu chưa có) hoặc liên kết tài khoản có sẵn với hợp đồng. */
    public function linkTenant(LinkTenantRequest $request, int $lease): RedirectResponse
    {
        $data = $request->validated();
        $data = $this->applySelectedTerm($data);
        $provisioned = DB::transaction(function () use ($request, $lease, $data): array {
            $record = Lease::query()->whereHas('room', fn ($query) => $query->where('owner_id', $request->user()->id))
                ->findOrFail($lease);
            $account = $this->provisioner->findOrCreate($data['email'], $record->tenant, $data['password'] ?? null, 'email');
            $record->tenantUser()->associate($account['user']);
            $record->save();

            return $account;
        });

        $message = $provisioned['created']
            ? "Đã tạo và liên kết tài khoản người thuê (Email: {$provisioned['user']->email} · Mật khẩu: {$provisioned['plain_password']})."
            : 'Đã liên kết tài khoản người thuê.';

        return back()->with('status', $message);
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

        $record->fill(Arr::only($data, ['room_id', 'tenant', 'starts_on', 'ends_on', 'deposit']) + [
            'allow_last_month_offset' => (bool) ($data['allow_last_month_offset'] ?? false),
            'move_out_notice_days' => (int) ($data['move_out_notice_days'] ?? $record->move_out_notice_days ?? 30),
            'auto_offset_overdue' => (bool) ($data['auto_offset_overdue'] ?? false),
            'overdue_offset_days' => (int) ($data['overdue_offset_days'] ?? $record->overdue_offset_days ?? 10),
        ])->save();

        return back()->with('status', 'Đã cập nhật hợp đồng và quy tắc tiền cọc.');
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

    /** Tự tính ngày kết thúc theo thời hạn đã chọn, tính cả ngày kết thúc trong hợp đồng. */
    private function applySelectedTerm(array $data): array
    {
        $months = (int) ($data['term_months'] ?? 0);
        if (in_array($months, [3, 6, 12], true)) {
            $data['ends_on'] = Carbon::parse($data['starts_on'])
                ->addMonthsNoOverflow($months)
                ->subDay()
                ->toDateString();
        }

        unset($data['term_months']);

        return $data;
    }
}
