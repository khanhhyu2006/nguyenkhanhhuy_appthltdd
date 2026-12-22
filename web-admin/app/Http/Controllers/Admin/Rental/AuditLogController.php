<?php

namespace App\Http\Controllers\Admin\Rental;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Hiển thị nhật ký hoạt động quản trị để đối soát mọi thay đổi quan trọng. */
class AuditLogController extends Controller
{
    /** Xem danh sách nhật ký thao tác của chủ trọ kèm bộ lọc hành động và từ khóa. */
    public function index(Request $request): View
    {
        $ownerId = $request->user()->id;
        $action = trim((string) $request->query('action', ''));
        $keyword = trim((string) $request->query('q', ''));

        $logs = AuditLog::query()
            ->with('actor')
            ->where('owner_id', $ownerId)
            ->when($action !== '', fn ($query) => $query->where('action', $action))
            ->when($keyword !== '', fn ($query) => $query->where('summary', 'like', '%'.$keyword.'%'))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $actions = AuditLog::query()
            ->where('owner_id', $ownerId)
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        return view('admin.audit-logs.index', compact('logs', 'actions', 'action', 'keyword'));
    }
}
