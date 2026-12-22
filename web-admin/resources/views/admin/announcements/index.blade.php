{{-- Trung tâm thông báo chung theo dãy trọ (đồng bộ hiển thị ngay trên ứng dụng người thuê). --}}
@extends('admin.shell')
@section('title', 'Thông báo dãy trọ')
@section('content')
@include('admin.partials.subtabs', ['group' => 'community'])
@php
    $priorityLabels = [
        'normal' => ['Thông thường', 'badge'],
        'important' => ['Quan trọng', 'badge active'],
        'urgent' => ['Khẩn cấp', 'badge attention'],
    ];
@endphp

<section class="panel operation-panel">
    <header>
        <div>
            <span class="eyebrow">LỊCH SỬ THÔNG BÁO</span>
            <h2>Danh sách thông báo đã gửi</h2>
        </div>
        <a class="button-link primary" href="{{ route('rentals.announcements.create') }}">+ Đăng thông báo</a>
    </header>
    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Tiêu đề & nội dung</th>
                    <th>Phạm vi</th>
                    <th>Mức độ</th>
                    <th>Ngày đăng</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($announcements as $item)
                    @php([$prioLabel, $prioClass] = $priorityLabels[$item->priority] ?? ['Thông thường', 'badge'])
                    <tr>
                        <td>
                            <strong>{{ $item->is_pinned ? '📌 ' : '' }}{{ $item->title }}</strong>
                            <small>{{ $item->body }}</small>
                        </td>
                        <td>{{ $item->building ?: 'Toàn khu trọ' }}</td>
                        <td><span class="{{ $prioClass }}">{{ $prioLabel }}</span></td>
                        <td>{{ $item->created_at?->format('d/m/Y H:i') }}</td>
                        <td>
                            <div class="table-actions">
                                <a class="button-link" href="{{ route('rentals.announcements.edit', $item->id) }}">Sửa / Ghim</a>
                                <a class="button-link danger-link" href="{{ route('rentals.announcements.delete.confirm', $item->id) }}">Xóa</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">Chưa có thông báo chung nào được phát hành.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $announcements->links() }}</div>
</section>
@endsection
