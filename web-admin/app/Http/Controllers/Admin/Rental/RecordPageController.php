<?php

namespace App\Http\Controllers\Admin\Rental;

use App\Http\Controllers\Controller;
use App\Models\CommunityPost;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\LeaseRequest as LeaseRequestModel;
use App\Models\Maintenance;
use App\Models\ParcelRequest;
use App\Models\Repair;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Hiển thị trang tạo mới và trang hồ sơ riêng cho từng loại dữ liệu quản trị. */
class RecordPageController extends Controller
{
    private const VIEW_FOLDERS = [
        'room' => 'rooms', 'lease' => 'leases', 'tenant' => 'tenants', 'invoice' => 'invoices',
        'maintenance' => 'maintenance', 'repair' => 'repairs', 'request' => 'lease-requests',
        'community' => 'community-posts', 'parcel' => 'parcel-requests',
    ];

    private const TITLES = [
        'room' => 'Phòng trọ', 'lease' => 'Hợp đồng thuê', 'tenant' => 'Người thuê',
        'invoice' => 'Phiếu thu', 'maintenance' => 'Lịch bảo trì', 'repair' => 'Yêu cầu sửa chữa',
        'request' => 'Yêu cầu hợp đồng', 'community' => 'Tin cộng đồng', 'parcel' => 'Yêu cầu nhận hàng',
    ];

    /** Mở màn hình nhập riêng cho các dữ liệu có chức năng tạo mới. */
    public function create(Request $request, string $type): View
    {
        abort_unless(in_array($type, ['room', 'lease', 'invoice', 'maintenance'], true), 404);
        [$rooms, $leases] = $this->formChoices($request);

        return view('admin.'.self::VIEW_FOLDERS[$type].'.create', [
            'type' => $type, 'title' => 'Thêm '.(self::TITLES[$type] ?? 'dữ liệu'), 'record' => null,
            'rooms' => $rooms, 'leases' => $leases, 'mode' => 'create',
        ]);
    }

    /** Nạp đúng bản ghi thuộc quyền chủ trọ và mở trang chi tiết riêng. */
    public function show(Request $request, string $type, int $record): View
    {
        $item = $this->findOwnedRecord($request, $type, $record);
        [$rooms, $leases] = $this->formChoices($request);

        return view('admin.'.self::VIEW_FOLDERS[$type].'.show', [
            'type' => $type, 'title' => self::TITLES[$type], 'record' => $item,
            'rooms' => $rooms, 'leases' => $leases,
        ]);
    }

    /** Mở biểu mẫu sửa riêng cho bản ghi đã chọn. */
    public function edit(Request $request, string $type, int $record): View
    {
        abort_unless(in_array($type, ['room', 'lease', 'tenant', 'invoice', 'maintenance', 'repair', 'request', 'community'], true), 404);
        $item = $this->findOwnedRecord($request, $type, $record);
        [$rooms, $leases] = $this->formChoices($request);

        return view('admin.'.self::VIEW_FOLDERS[$type].'.edit', [
            'type' => $type, 'title' => 'Cập nhật '.(self::TITLES[$type] ?? 'dữ liệu'), 'record' => $item,
            'rooms' => $rooms, 'leases' => $leases, 'mode' => 'edit',
        ]);
    }

    /** Mở trang xác nhận riêng, chỉ cho phép xóa bản ghi chưa có lịch sử liên quan. */
    public function confirmDelete(Request $request, string $type, int $record): View
    {
        abort_unless(in_array($type, ['room', 'lease', 'invoice', 'maintenance'], true), 404);
        $item = $this->findOwnedRecord($request, $type, $record);
        [$canDelete, $reason] = match ($type) {
            'room' => ! $item->leases()->exists() && ! $item->maintenanceTasks()->exists()
                ? [true, null] : [false, 'Phòng đã có hợp đồng hoặc lịch bảo trì nên không thể xóa.'],
            'lease' => ! $item->invoices()->exists() && ! $item->members()->exists() && ! $item->requests()->exists()
                && ! $item->repairs()->exists() && ! $item->communityPosts()->exists()
                ? [true, null] : [false, 'Hợp đồng đã có hóa đơn hoặc hoạt động liên quan nên cần giữ để bảo toàn lịch sử.'],
            'invoice' => $item->paid_at === null ? [true, null] : [false, 'Phiếu đã thanh toán nên không thể xóa.'],
            'maintenance' => $item->completed_at === null ? [true, null] : [false, 'Lịch bảo trì đã hoàn tất nên cần giữ làm lịch sử.'],
        };

        return view('admin.'.self::VIEW_FOLDERS[$type].'.delete', [
            'type' => $type, 'title' => 'Xác nhận xóa '.(self::TITLES[$type] ?? 'bản ghi'),
            'record' => $item, 'canDelete' => $canDelete, 'reason' => $reason,
            'deleteRoute' => 'rentals.'.(['room' => 'room', 'lease' => 'lease', 'invoice' => 'invoice', 'maintenance' => 'maintenance'][$type]).'.delete',
            'back' => route('rentals.record.show', ['type' => $type, 'record' => $record]),
        ]);
    }

    /** Tìm bản ghi bằng phạm vi của chủ trọ hiện đăng nhập. */
    private function findOwnedRecord(Request $request, string $type, int $record): mixed
    {
        $ownerId = $request->user()->id;
        $query = match ($type) {
            'room' => Room::query()->with('assets')->where('owner_id', $ownerId),
            'lease', 'tenant' => Lease::query()->with(['room.assets', 'tenantUser', 'members.user', 'depositTransactions.invoice', 'invoices', 'residentProfiles'])
                ->whereHas('room', fn ($query) => $query->where('owner_id', $ownerId)),
            'invoice' => Invoice::query()->with(['lease.room', 'paidBy'])->whereHas('lease.room', fn ($query) => $query->where('owner_id', $ownerId)),
            'maintenance' => Maintenance::query()->with('room')->whereHas('room', fn ($query) => $query->where('owner_id', $ownerId)),
            'repair' => Repair::query()->with(['lease.room', 'tenant', 'images'])->whereHas('lease.room', fn ($query) => $query->where('owner_id', $ownerId)),
            'request' => LeaseRequestModel::query()->with(['lease.room', 'tenant'])->whereHas('lease.room', fn ($query) => $query->where('owner_id', $ownerId)),
            'community' => CommunityPost::query()->with(['lease.room', 'author', 'images', 'members.user'])->where('owner_id', $ownerId),
            'parcel' => ParcelRequest::query()->with(['lease.room', 'author', 'helper'])->where('owner_id', $ownerId),
            default => abort(404),
        };

        return $query->findOrFail($record);
    }

    /** Chuẩn bị danh sách phòng và hợp đồng thuộc chủ trọ cho các biểu mẫu. */
    private function formChoices(Request $request): array
    {
        $rooms = Room::query()->where('owner_id', $request->user()->id)->orderBy('building')->orderBy('code')->get();
        $occupiedRooms = Lease::query()
            ->whereIn('room_id', $rooms->pluck('id'))
            ->whereDate('starts_on', '<=', today())
            ->whereDate('ends_on', '>=', today())
            ->orderByDesc('starts_on')
            ->get()
            ->unique('room_id')
            ->keyBy('room_id');
        $rooms->each(fn (Room $room) => $room->setRelation('currentLease', $occupiedRooms->get($room->id)));
        $leases = Lease::query()->with('room')->whereHas('room', fn ($query) => $query->where('owner_id', $request->user()->id))
            ->orderByDesc('starts_on')->get();

        return [$rooms, $leases];
    }
}
