{{-- Nhật ký hoạt động quản trị (Audit Log). --}}
@extends('admin.shell')
@section('title', 'Nhật ký quản trị')
@section('content')
<section class="panel operation-panel">
    <header>
        <div>
            <span class="eyebrow">ĐỐI SOÁT VẬN HÀNH</span>
            <h2>Nhật ký hoạt động quản trị</h2>
        </div>
        <form class="search" method="get" action="{{ route('rentals.audit-logs.index') }}" style="padding:0;">
            <input name="q" value="{{ $keyword }}" placeholder="Tìm nội dung thao tác...">
            <select name="action" style="width:auto;">
                <option value="">Tất cả loại thao tác</option>
                @foreach($actions as $actionName)
                    <option value="{{ $actionName }}" @selected($action === $actionName)>{{ $actionName }}</option>
                @endforeach
            </select>
            <button type="submit">Lọc</button>
        </form>
    </header>

    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Thời gian</th>
                    <th>Người thực hiện</th>
                    <th>Mã thao tác</th>
                    <th>Chi tiết thay đổi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td>{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                        <td>{{ $log->actor?->full_name ?: 'Hệ thống' }}</td>
                        <td><span class="badge">{{ $log->action }}</span></td>
                        <td>{{ $log->summary }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty">Chưa có bản ghi nhật ký quản trị nào.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $logs->links() }}</div>
</section>
@endsection
