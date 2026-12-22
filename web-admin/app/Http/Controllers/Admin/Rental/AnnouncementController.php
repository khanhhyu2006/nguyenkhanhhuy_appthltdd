<?php

namespace App\Http\Controllers\Admin\Rental;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Room;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Quản lý trung tâm thông báo chung theo từng dãy trọ hoặc toàn khu trọ. */
class AnnouncementController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    /** Hiển thị danh sách thông báo đã phát hành. */
    public function index(Request $request): View
    {
        $announcements = Announcement::query()
            ->where('owner_id', $request->user()->id)
            ->orderByDesc('is_pinned')
            ->latest('id')
            ->paginate(20);

        return view('admin.announcements.index', compact('announcements'));
    }

    /** Hiển thị trang tạo mới thông báo chung cho dãy trọ. */
    public function create(Request $request): View
    {
        $buildings = Room::query()
            ->where('owner_id', $request->user()->id)
            ->distinct()
            ->orderBy('building')
            ->pluck('building');

        return view('admin.announcements.create', compact('buildings'));
    }

    /** Phát hành thông báo mới cho một dãy trọ hoặc toàn bộ cư dân (hiển thị ngay trên app). */
    public function store(Request $request): RedirectResponse
    {
        $ownerId = $request->user()->id;
        $data = $this->validateAnnouncement($request);

        $building = trim((string) ($data['building'] ?? ''));
        $announcement = Announcement::create([
            'owner_id' => $ownerId,
            'building' => $building !== '' ? $building : null,
            'title' => trim($data['title']),
            'body' => trim($data['body']),
            'priority' => $data['priority'],
            'is_pinned' => ! empty($data['is_pinned']),
        ]);

        $this->audit->record(
            $ownerId,
            $ownerId,
            'announcement.create',
            'announcement',
            $announcement->id,
            sprintf('Đăng thông báo "%s" tới %s.', $announcement->title, $announcement->building ?: 'tất cả dãy trọ'),
        );

        return redirect()->route('rentals.announcements.index')->with('status', 'Đã phát hành thông báo tới cư dân.');
    }

    /** Hiển thị trang chỉnh sửa thông báo riêng. */
    public function edit(Request $request, int $announcement): View
    {
        $ownerId = $request->user()->id;
        $record = Announcement::query()->where('owner_id', $ownerId)->findOrFail($announcement);
        $buildings = Room::query()
            ->where('owner_id', $ownerId)
            ->distinct()
            ->orderBy('building')
            ->pluck('building');

        return view('admin.announcements.edit', compact('record', 'buildings'));
    }

    /** Cập nhật nội dung hoặc ghim của thông báo đã đăng. */
    public function update(Request $request, int $announcement): RedirectResponse
    {
        $ownerId = $request->user()->id;
        $record = Announcement::query()->where('owner_id', $ownerId)->findOrFail($announcement);
        $data = $this->validateAnnouncement($request);

        $building = trim((string) ($data['building'] ?? ''));
        $record->fill([
            'building' => $building !== '' ? $building : null,
            'title' => trim($data['title']),
            'body' => trim($data['body']),
            'priority' => $data['priority'],
            'is_pinned' => ! empty($data['is_pinned']),
        ])->save();

        $this->audit->record(
            $ownerId,
            $ownerId,
            'announcement.update',
            'announcement',
            $record->id,
            sprintf('Cập nhật thông báo "%s".', $record->title),
        );

        return redirect()->route('rentals.announcements.index')->with('status', 'Đã cập nhật thông báo.');
    }

    /** Bật/tắt ghim thông báo quan trọng trên đầu danh sách. */
    public function togglePin(Request $request, int $announcement): RedirectResponse
    {
        $ownerId = $request->user()->id;
        $record = Announcement::query()->where('owner_id', $ownerId)->findOrFail($announcement);
        $record->is_pinned = ! $record->is_pinned;
        $record->save();

        $this->audit->record(
            $ownerId,
            $ownerId,
            'announcement.pin',
            'announcement',
            $record->id,
            ($record->is_pinned ? 'Ghim' : 'Bỏ ghim').' thông báo "'.$record->title.'".',
        );

        return back()->with('status', $record->is_pinned ? 'Đã ghim thông báo lên đầu.' : 'Đã bỏ ghim thông báo.');
    }

    /** Hiển thị trang xác nhận xóa thông báo riêng. */
    public function confirmDelete(Request $request, int $announcement): View
    {
        $record = Announcement::query()->where('owner_id', $request->user()->id)->findOrFail($announcement);

        return view('admin.announcements.delete', compact('record'));
    }

    /** Xóa thông báo thuộc chủ trọ hiện tại. */
    public function destroy(Request $request, int $announcement): RedirectResponse
    {
        $ownerId = $request->user()->id;
        $record = Announcement::query()->where('owner_id', $ownerId)->findOrFail($announcement);
        $title = $record->title;
        $id = $record->id;
        $record->delete();

        $this->audit->record($ownerId, $ownerId, 'announcement.delete', 'announcement', $id, "Xóa thông báo \"{$title}\".");

        return redirect()->route('rentals.announcements.index')->with('status', 'Đã xóa thông báo.');
    }

    /** Kiểm tra dữ liệu thông báo với nhãn tiếng Việt. */
    private function validateAnnouncement(Request $request): array
    {
        return $request->validate([
            'building' => ['nullable', 'string', 'max:80'],
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:3000'],
            'priority' => ['required', 'in:normal,important,urgent'],
            'is_pinned' => ['nullable', 'boolean'],
        ], [], [
            'building' => 'phạm vi dãy trọ',
            'title' => 'tiêu đề thông báo',
            'body' => 'nội dung thông báo',
            'priority' => 'mức độ ưu tiên',
        ]);
    }
}
