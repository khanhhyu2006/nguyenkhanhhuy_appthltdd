<?php

namespace App\Http\Controllers\Admin\Rental;

use App\Http\Controllers\Controller;
use App\Models\Lease;
use App\Models\ResidentProfile;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Quản lý hồ sơ CCCD và khai báo tạm trú / tạm vắng của người thuê và người ở ghép. */
class ResidentProfileController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    /** Hiển thị danh sách hồ sơ CCCD & trạng thái tạm trú thuộc chủ trọ. */
    public function index(Request $request): View
    {
        $ownerId = $request->user()->id;
        $status = (string) $request->query('status', '');
        $keyword = trim((string) $request->query('q', ''));

        $profiles = ResidentProfile::query()
            ->with(['lease.room'])
            ->where('owner_id', $ownerId)
            ->when(in_array($status, ['pending', 'declared', 'expired'], true), fn ($q) => $q->where('residence_status', $status))
            ->when($keyword !== '', function ($query) use ($keyword): void {
                $query->where(function ($sub) use ($keyword): void {
                    $sub->where('full_name', 'like', '%'.$keyword.'%')
                        ->orWhere('cccd_number', 'like', '%'.$keyword.'%')
                        ->orWhere('phone', 'like', '%'.$keyword.'%');
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $allCounts = ResidentProfile::query()
            ->where('owner_id', $ownerId)
            ->selectRaw('residence_status, COUNT(*) as total')
            ->groupBy('residence_status')
            ->pluck('total', 'residence_status');

        $expiringSoonCount = ResidentProfile::query()
            ->where('owner_id', $ownerId)
            ->where('residence_status', 'declared')
            ->whereNotNull('residence_expires_on')
            ->whereDate('residence_expires_on', '<=', today()->addDays(15)->toDateString())
            ->count();

        return view('admin.residents.index', compact(
            'profiles',
            'status',
            'keyword',
            'allCounts',
            'expiringSoonCount',
        ));
    }

    /** Hiển thị trang thêm mới hồ sơ CCCD & khai báo tạm trú. */
    public function create(Request $request): View
    {
        $leases = Lease::query()
            ->with('room')
            ->whereHas('room', fn ($query) => $query->where('owner_id', $request->user()->id))
            ->orderByDesc('starts_on')
            ->get();

        return view('admin.residents.create', compact('leases'));
    }

    /** Thêm mới hồ sơ CCCD và trạng thái khai báo tạm trú cho hợp đồng thuê. */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateProfile($request, true);
        $ownerId = $request->user()->id;

        $lease = Lease::query()
            ->with('room')
            ->whereHas('room', fn ($query) => $query->where('owner_id', $ownerId))
            ->findOrFail((int) $data['lease_id']);

        $profile = ResidentProfile::create($data + ['owner_id' => $ownerId, 'lease_id' => $lease->id]);

        $this->audit->record(
            $ownerId,
            $ownerId,
            'resident.create',
            'resident_profile',
            $profile->id,
            sprintf('Thêm hồ sơ CCCD %s (%s) tại %s · %s.', $profile->full_name, $profile->cccd_number, $lease->room->building, $lease->room->code),
        );

        return redirect()->route('rentals.residents.index')->with('status', 'Đã lưu hồ sơ CCCD & thông tin tạm trú cho cư dân.');
    }

    /** Hiển thị trang chỉnh sửa hồ sơ CCCD & trạng thái tạm trú riêng. */
    public function edit(Request $request, int $profile): View
    {
        $record = ResidentProfile::query()
            ->with('lease.room')
            ->where('owner_id', $request->user()->id)
            ->findOrFail($profile);

        return view('admin.residents.edit', compact('record'));
    }

    /** Cập nhật thông tin CCCD hoặc trạng thái khai báo tạm trú. */
    public function update(Request $request, int $profile): RedirectResponse
    {
        $ownerId = $request->user()->id;
        $record = ResidentProfile::query()->where('owner_id', $ownerId)->findOrFail($profile);
        $data = $this->validateProfile($request, false);

        $record->fill($data)->save();

        $this->audit->record(
            $ownerId,
            $ownerId,
            'resident.update',
            'resident_profile',
            $record->id,
            sprintf('Cập nhật tạm trú/CCCD của %s → trạng thái %s.', $record->full_name, $record->residence_status),
        );

        return redirect()->route('rentals.residents.index')->with('status', 'Đã cập nhật hồ sơ CCCD & tạm trú.');
    }

    /** Hiển thị trang xác nhận xóa hồ sơ CCCD riêng. */
    public function confirmDelete(Request $request, int $profile): View
    {
        $record = ResidentProfile::query()
            ->with('lease.room')
            ->where('owner_id', $request->user()->id)
            ->findOrFail($profile);

        return view('admin.residents.delete', compact('record'));
    }

    /** Trả ảnh CCCD mặt trước/sau cho chủ trọ quản lý hồ sơ để đối chiếu trực tiếp. */
    public function showCccdImage(Request $request, int $profile, string $side): StreamedResponse
    {
        $record = ResidentProfile::query()->where('owner_id', $request->user()->id)->findOrFail($profile);
        $path = $side === 'front' ? $record->cccd_front_path : $record->cccd_back_path;
        $mime = ($side === 'front' ? $record->cccd_front_mime : $record->cccd_back_mime) ?: 'image/jpeg';

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    /** Xóa hồ sơ CCCD của cư dân thuộc quyền chủ trọ. */
    public function destroy(Request $request, int $profile): RedirectResponse
    {
        $ownerId = $request->user()->id;
        $record = ResidentProfile::query()->where('owner_id', $ownerId)->findOrFail($profile);
        $name = $record->full_name;
        $id = $record->id;
        $paths = array_filter([$record->cccd_front_path, $record->cccd_back_path]);
        $record->delete();

        foreach ($paths as $path) {
            Storage::disk('local')->delete($path);
        }

        $this->audit->record($ownerId, $ownerId, 'resident.delete', 'resident_profile', $id, "Xóa hồ sơ CCCD của {$name}.");

        return redirect()->route('rentals.residents.index')->with('status', 'Đã xóa hồ sơ CCCD.');
    }

    /** Kiểm tra dữ liệu CCCD và tạm trú bằng thông báo tiếng Việt. */
    private function validateProfile(Request $request, bool $requireLease): array
    {
        $rules = [
            'full_name' => ['required', 'string', 'max:120'],
            'role_type' => ['required', 'in:primary,roommate'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'in:male,female,other'],
            'phone' => ['nullable', 'string', 'max:30'],
            'permanent_address' => ['nullable', 'string', 'max:500'],
            'cccd_number' => ['required', 'string', 'max:30'],
            'cccd_issued_on' => ['nullable', 'date'],
            'cccd_issued_place' => ['nullable', 'string', 'max:150'],
            'residence_status' => ['required', 'in:pending,declared,expired'],
            'residence_expires_on' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:500'],
        ];

        if ($requireLease) {
            $rules['lease_id'] = ['required', 'integer'];
        }

        return $request->validate($rules, [], [
            'lease_id' => 'hợp đồng thuê',
            'full_name' => 'họ tên cư dân',
            'role_type' => 'vai trò',
            'date_of_birth' => 'ngày sinh',
            'gender' => 'giới tính',
            'phone' => 'số điện thoại',
            'permanent_address' => 'địa chỉ thường trú',
            'cccd_number' => 'số CCCD',
            'cccd_issued_on' => 'ngày cấp CCCD',
            'cccd_issued_place' => 'nơi cấp CCCD',
            'residence_status' => 'trạng thái tạm trú',
            'residence_expires_on' => 'ngày hết hạn tạm trú',
            'note' => 'ghi chú',
        ]);
    }
}
