{{-- Màn hình quản trị mục: rooms. --}}
@extends('admin.shell')
@section('title', $titles['rooms'])
@section('content')
<section class="panel operation-panel" data-table-filter>
    <header>
        <h2>Danh sách phòng</h2>
        <a class="button-link primary" href="{{ route('rentals.record.create', 'room') }}">+ Thêm phòng</a>
    </header>
    <div class="table-filter-bar">
        <input type="search" data-filter-search placeholder="Tìm nhanh tên phòng, dãy trọ, người thuê...">
        <select data-filter-building aria-label="Lọc theo dãy trọ">
            <option value="">Tất cả dãy trọ</option>
            @foreach($buildings as $buildingName)
                <option value="{{ $buildingName }}">{{ $buildingName }}</option>
            @endforeach
        </select>
        <div class="filter-pills" role="group" aria-label="Lọc trạng thái phòng">
            <button type="button" class="filter-pill is-active" data-filter-status="all">Tất cả</button>
            <button type="button" class="filter-pill" data-filter-status="vacant">Đang trống</button>
            <button type="button" class="filter-pill" data-filter-status="occupied">Đang ở</button>
            <button type="button" class="filter-pill" data-filter-status="expiring">Sắp hết HĐ</button>
        </div>
        <span class="muted" data-filter-count></span>
    </div>
    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Khu · phòng</th>
                    <th>Trạng thái</th>
                    <th>Người thuê</th>
                    <th>Tiền phòng</th>
                    <th>Giá điện · nước</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rooms as $room)
                    @php
                        $lease = $occupied->get($room->id);
                        $isExpiring = $lease && $lease->ends_on <= today()->addDays(30)->toDateString();
                        $rowStatus = !$lease ? 'vacant' : ($isExpiring ? 'expiring' : 'occupied');
                    @endphp
                    <tr data-filter-row data-status="{{ $rowStatus }}" data-building="{{ $room->building }}">
                        <td><strong>{{ $roomNames[$room->id] }}</strong></td>
                        <td>
                            <span @class(['badge', 'active' => $lease && !$isExpiring, 'attention' => $isExpiring])>
                                {{ !$lease ? 'Đang trống' : ($isExpiring ? 'Sắp hết hợp đồng' : 'Đang ở') }}
                            </span>
                        </td>
                        <td>{{ $lease?->tenant ?? '—' }}</td>
                        <td>{{ number_format($room->rent, 0, ',', '.') }} ₫</td>
                        <td>{{ number_format($room->electricity_rate) }} · {{ number_format($room->water_rate) }} ₫</td>
                        <td>
                            <div class="table-actions">
                                @if(!$lease)
                                    <a class="button-link primary" href="{{ route('rentals.record.create', ['type' => 'lease', 'room_id' => $room->id]) }}">+ Cho thuê</a>
                                @endif
                                <a class="button-link" href="{{ route('rentals.record.show', ['type' => 'room', 'record' => $room->id]) }}">Chi tiết</a>
                                <a class="button-link" href="{{ route('rentals.record.edit', ['type' => 'room', 'record' => $room->id]) }}">Sửa</a>
                                <a class="button-link danger-link" href="{{ route('rentals.record.delete.confirm', ['type' => 'room', 'record' => $room->id]) }}">Xóa</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">Chưa có phòng.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
