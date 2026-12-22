<?php

namespace App\Http\Controllers\Admin\Rental;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\RoomAsset;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Quản lý tài sản / nội thất bàn giao gắn theo từng phòng trọ. */
class RoomAssetController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    /** Hiển thị trang thêm tài sản bàn giao riêng cho phòng. */
    public function create(Request $request, int $room): View
    {
        $roomModel = Room::query()->where('owner_id', $request->user()->id)->findOrFail($room);

        return view('admin.room-assets.create', compact('roomModel'));
    }

    /** Thêm tài sản / nội thất bàn giao mới cho phòng thuộc chủ trọ. */
    public function store(Request $request, int $room): RedirectResponse
    {
        $ownerId = $request->user()->id;
        $roomModel = Room::query()->where('owner_id', $ownerId)->findOrFail($room);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'condition' => ['required', 'in:new,good,fair,damaged'],
            'estimated_value' => ['required', 'integer', 'min:0', 'max:500000000'],
            'note' => ['nullable', 'string', 'max:300'],
        ], [], [
            'name' => 'tên tài sản',
            'quantity' => 'số lượng',
            'condition' => 'tình trạng',
            'estimated_value' => 'giá trị ước tính',
            'note' => 'ghi chú',
        ]);

        $asset = $roomModel->assets()->create($data);

        $this->audit->record(
            $ownerId,
            $ownerId,
            'room_asset.create',
            'room_asset',
            $asset->id,
            sprintf('Thêm tài sản "%s" (SL: %d) cho phòng %s · %s.', $asset->name, $asset->quantity, $roomModel->building, $roomModel->code),
        );

        return redirect()
            ->route('rentals.record.show', ['type' => 'room', 'record' => $roomModel->id])
            ->with('status', 'Đã thêm tài sản bàn giao vào danh mục phòng.');
    }

    /** Hiển thị trang chỉnh sửa tài sản bàn giao riêng cho phòng. */
    public function edit(Request $request, int $room, int $asset): View
    {
        $roomModel = Room::query()->where('owner_id', $request->user()->id)->findOrFail($room);
        $record = RoomAsset::query()->where('room_id', $roomModel->id)->findOrFail($asset);

        return view('admin.room-assets.edit', compact('roomModel', 'record'));
    }

    /** Cập nhật tình trạng hoặc số lượng tài sản của phòng. */
    public function update(Request $request, int $room, int $asset): RedirectResponse
    {
        $ownerId = $request->user()->id;
        $roomModel = Room::query()->where('owner_id', $ownerId)->findOrFail($room);
        $record = RoomAsset::query()->where('room_id', $roomModel->id)->findOrFail($asset);

        $data = $request->validate([
            'condition' => ['required', 'in:new,good,fair,damaged'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'estimated_value' => ['nullable', 'integer', 'min:0', 'max:500000000'],
            'note' => ['nullable', 'string', 'max:300'],
        ], [], [
            'condition' => 'tình trạng',
            'quantity' => 'số lượng',
            'estimated_value' => 'giá trị ước tính',
            'note' => 'ghi chú',
        ]);

        $record->fill($data)->save();

        $this->audit->record(
            $ownerId,
            $ownerId,
            'room_asset.update',
            'room_asset',
            $record->id,
            sprintf('Cập nhật tài sản "%s" tại phòng %s · %s → %s.', $record->name, $roomModel->building, $roomModel->code, $record->condition),
        );

        return redirect()
            ->route('rentals.record.show', ['type' => 'room', 'record' => $roomModel->id])
            ->with('status', 'Đã cập nhật tình trạng tài sản phòng.');
    }

    /** Hiển thị trang xác nhận xóa tài sản phòng riêng. */
    public function confirmDelete(Request $request, int $room, int $asset): View
    {
        $roomModel = Room::query()->where('owner_id', $request->user()->id)->findOrFail($room);
        $record = RoomAsset::query()->where('room_id', $roomModel->id)->findOrFail($asset);

        return view('admin.room-assets.delete', compact('roomModel', 'record'));
    }

    /** Xóa tài sản khỏi danh mục phòng. */
    public function destroy(Request $request, int $room, int $asset): RedirectResponse
    {
        $ownerId = $request->user()->id;
        $roomModel = Room::query()->where('owner_id', $ownerId)->findOrFail($room);
        $record = RoomAsset::query()->where('room_id', $roomModel->id)->findOrFail($asset);
        $name = $record->name;
        $id = $record->id;
        $record->delete();

        $this->audit->record(
            $ownerId,
            $ownerId,
            'room_asset.delete',
            'room_asset',
            $id,
            sprintf('Xóa tài sản "%s" khỏi phòng %s · %s.', $name, $roomModel->building, $roomModel->code),
        );

        return redirect()
            ->route('rentals.record.show', ['type' => 'room', 'record' => $roomModel->id])
            ->with('status', 'Đã xóa tài sản khỏi phòng.');
    }
}
