<?php

namespace App\Http\Controllers\Admin\Rental;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AddLeaseMemberRequest;
use App\Models\Lease;
use App\Models\LeaseMember;
use App\Services\TenantAccountProvisioner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Quản lý người ở ghép theo từng hợp đồng thuê và cấp tài khoản app khi đăng ký ở ghép. */
class LeaseMemberController extends Controller
{
    public function __construct(private readonly TenantAccountProvisioner $provisioner) {}

    /** Thêm người ở ghép; tự tạo tài khoản app mới (hoặc liên kết tài khoản có sẵn) khi nhập email. */
    public function store(AddLeaseMemberRequest $request, int $lease): RedirectResponse
    {
        $data = $request->validated();
        $joinedOn = $data['joined_on'];
        $email = filled($data['email'] ?? null) ? mb_strtolower(trim($data['email'])) : null;

        $provisioned = DB::transaction(function () use ($request, $lease, $data, $joinedOn, $email): ?array {
            $contract = Lease::query()->with('room')
                ->whereHas('room', fn ($query) => $query->where('owner_id', $request->user()->id))
                ->findOrFail($lease);

            if ($joinedOn < $contract->starts_on->toDateString() || $joinedOn > $contract->ends_on->toDateString()) {
                throw ValidationException::withMessages([
                    'joined_on' => 'Ngày vào ở phải nằm trong thời hạn hợp đồng.',
                ]);
            }

            if ($email && $contract->members()->whereNull('left_on')->where('email', $email)->exists()) {
                throw ValidationException::withMessages(['email' => 'Người này đã được thêm vào hợp đồng.']);
            }

            $account = $email
                ? $this->provisioner->findOrCreate($email, $data['full_name'], $data['password'] ?? null, 'email')
                : null;

            if ($account && (int) $contract->tenant_user_id === (int) $account['user']->id) {
                throw ValidationException::withMessages(['email' => 'Đây là người thuê chính của hợp đồng.']);
            }

            $contract->members()->create([
                'user_id' => $account ? $account['user']->id : null,
                'full_name' => trim($data['full_name']),
                'email' => $email,
                'phone' => isset($data['phone']) ? trim($data['phone']) : null,
                'joined_on' => $joinedOn,
            ]);

            return $account;
        });

        if ($provisioned && $provisioned['created']) {
            $message = "Đã thêm người ở ghép và tạo tài khoản app mới (Email: {$provisioned['user']->email} · Mật khẩu: {$provisioned['plain_password']}).";
        } elseif ($provisioned) {
            $message = 'Đã thêm thành viên và liên kết tài khoản ứng dụng.';
        } else {
            $message = 'Đã thêm thành viên ở ghép (chưa cấp tài khoản app vì chưa nhập email).';
        }

        return back()->with('status', $message);
    }

    /** Ghi nhận ngày rời phòng nhưng vẫn giữ lịch sử thành viên trên hợp đồng. */
    public function leave(Request $request, int $lease, int $member): RedirectResponse
    {
        $record = LeaseMember::query()
            ->where('lease_id', $lease)
            ->whereHas('lease.room', fn ($query) => $query->where('owner_id', $request->user()->id))
            ->findOrFail($member);

        if ($record->left_on === null) {
            $record->left_on = today();
            $record->save();
        }

        return back()->with('status', 'Đã cập nhật thành viên rời phòng.');
    }
}
