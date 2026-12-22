{{-- Quản lý hồ sơ CCCD & Khai báo tạm trú của người thuê chính và người ở ghép. --}}
@extends('admin.shell')
@section('title', 'Hồ sơ CCCD & Tạm trú')
@section('content')
@include('admin.partials.subtabs', ['group' => 'leases'])
@php
    $statusLabels = [
        'pending' => ['Chờ khai báo', 'badge attention'],
        'declared' => ['Đã khai báo', 'badge active'],
        'expired' => ['Hết hạn tạm trú', 'badge attention'],
    ];
    $roleLabels = ['primary' => 'Người thuê chính', 'roommate' => 'Người ở ghép'];
@endphp

<div class="metrics">
    <div class="panel metric"><strong>{{ (int) ($allCounts['declared'] ?? 0) }}</strong>Đã khai báo tạm trú</div>
    <div class="panel metric"><strong>{{ (int) ($allCounts['pending'] ?? 0) }}</strong>Chờ khai báo</div>
    <div class="panel metric"><strong>{{ (int) ($allCounts['expired'] ?? 0) }}</strong>Đã hết hạn</div>
    <div class="panel metric"><strong>{{ $expiringSoonCount }}</strong>Sắp hết hạn (15 ngày tới)</div>
</div>

<section class="panel operation-panel">
    <header>
        <div>
            <span class="eyebrow">DANH SÁCH CƯ DÂN</span>
            <h2>Theo dõi CCCD & tình trạng tạm trú</h2>
        </div>
        <a class="button-link primary" href="{{ route('rentals.residents.create') }}">+ Thêm hồ sơ CCCD</a>
    </header>

    <form class="search" method="get" action="{{ route('rentals.residents.index') }}">
        <input name="q" value="{{ $keyword }}" placeholder="Tìm tên, số CCCD, SĐT...">
        <select name="status" style="width:auto;">
            <option value="">Tất cả trạng thái</option>
            <option value="pending" @selected($status === 'pending')>Chờ khai báo</option>
            <option value="declared" @selected($status === 'declared')>Đã khai báo</option>
            <option value="expired" @selected($status === 'expired')>Hết hạn</option>
        </select>
        <button type="submit">Lọc</button>
    </form>

    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Cư dân · vai trò</th>
                    <th>Phòng · hợp đồng</th>
                    <th>CCCD / SĐT</th>
                    <th>Trạng thái tạm trú</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($profiles as $profile)
                    @php([$label, $badgeClass] = $statusLabels[$profile->residence_status] ?? ['Không rõ', 'badge'])
                    <tr>
                        <td>
                            <strong>{{ $profile->full_name }}</strong>
                            <small>{{ $roleLabels[$profile->role_type] ?? $profile->role_type }}</small>
                            @if($profile->date_of_birth)<small>Sinh: {{ $profile->date_of_birth->format('d/m/Y') }}{{ $profile->gender ? ' · '.(['male' => 'Nam', 'female' => 'Nữ', 'other' => 'Khác'][$profile->gender] ?? '') : '' }}</small>@endif
                            @if($profile->note)<small>{{ $profile->note }}</small>@endif
                        </td>
                        <td>
                            <strong>{{ $profile->lease->room->building }} · {{ $profile->lease->room->code }}</strong>
                            <small>HĐ: {{ $profile->lease->tenant }}</small>
                        </td>
                        <td>
                            <strong>{{ $profile->cccd_number }}</strong>
                            @if($profile->cccd_issued_on)<small>Cấp: {{ $profile->cccd_issued_on->format('d/m/Y') }}</small>@endif
                            @if($profile->cccd_front_path && $profile->cccd_back_path)
                                <small><span class="badge active">Ảnh CCCD: Đủ 2 mặt</span></small>
                            @elseif($profile->cccd_front_path || $profile->cccd_back_path)
                                <small><span class="badge attention">Ảnh CCCD: 1 mặt</span></small>
                            @endif
                            @if($profile->phone)<small>SĐT: {{ $profile->phone }}</small>@endif
                            @if($profile->permanent_address)<small>Thường trú: {{ $profile->permanent_address }}</small>@endif
                        </td>
                        <td>
                            <span class="{{ $badgeClass }}">{{ $label }}</span>
                            @if($profile->residence_expires_on)
                                <small>Hạn: {{ $profile->residence_expires_on->format('d/m/Y') }}</small>
                            @endif
                            @if($profile->submitted_at)<small>Người thuê gửi: {{ $profile->submitted_at->format('d/m/Y H:i') }}</small>@endif
                        </td>
                        <td>
                            <div class="table-actions">
                                <a class="button-link" href="{{ route('rentals.residents.edit', $profile->id) }}">Sửa</a>
                                <a class="button-link danger-link" href="{{ route('rentals.residents.delete.confirm', $profile->id) }}">Xóa</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">Chưa có hồ sơ CCCD / tạm trú nào.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $profiles->links() }}</div>
</section>
@endsection
