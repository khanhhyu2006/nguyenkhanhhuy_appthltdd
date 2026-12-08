<?php

namespace App\Http\Controllers\Admin\Rental;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AddLeaseMemberRequest;
use App\Models\Lease;
use App\Models\LeaseMember;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Quản lý người ở ghép theo từng hợp đồng thuê. */
class LeaseMemberController extends Controller
{
    /** Thêm người ở ghép và tự liên kết tài khoản nếu email đã đăng ký app. */
    public function store(AddLeaseMemberRequest $request, int $lease): RedirectResponse
    {
        $contract = Lease::query()->with('room')
            ->whereHas('room', fn ($query) => $query->where('owner_id', $request->user()->id))
            ->findOrFail($lease);
        $data = $request->validated();
        $joinedOn = $data['joined_on'];

        if ($joinedOn < $contract->starts_on->toDateString() || $joinedOn > $contract->ends_on->toDateString()) {
            throw ValidationException::withMessages([
                'joined_on' => 'Ngày vào ở phải nằm trong thời hạn hợp đồng.',
            ]);
        }

        $email = filled($data['email'] ?? null) ? mb_strtolower(trim($data['email'])) : null;
        $linkedUser = $email
            ? User::query()->where('email', $email)->where('role', 'user')->where('is_active', true)->first()
            : null;

        if ($linkedUser && (int) $contract->tenant_user_id === (int) $linkedUser->id) {
            throw ValidationException::withMessages(['email' => 'Đây là người thuê chính của hợp đồng.']);
        }

        $duplicate = $email && $contract->members()->whereNull('left_on')->where('email', $email)->exists();

        if ($duplicate) {
            throw ValidationException::withMessages(['email' => 'Người này đã được thêm vào hợp đồng.']);
        }

        $contract->members()->create([
            'user_id' => $linkedUser?->id,
            'full_name' => trim($data['full_name']),
            'email' => $email,
            'phone' => isset($data['phone']) ? trim($data['phone']) : null,
            'joined_on' => $joinedOn,
        ]);

        $message = $linkedUser
            ? 'Đã thêm thành viên và liên kết tài khoản ứng dụng.'
            : 'Đã thêm thành viên. Người này có thể liên kết app sau khi tạo tài khoản bằng email đã nhập.';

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
