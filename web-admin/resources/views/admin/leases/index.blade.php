{{-- Màn hình quản trị mục: leases. --}}
@extends('admin.shell')
@section('title', $titles['leases'])
@section('content')
@include('admin.partials.subtabs', ['group' => 'leases'])
<section class="panel operation-panel" data-table-filter>
    <header>
        <h2>Danh sách hợp đồng &amp; Sổ cái tiền cọc</h2>
        <div class="table-actions">
            <a class="button-link" href="{{ route('rentals.deposit.run-overdue.page') }}">Quét trừ cọc quá hạn</a>
            <a class="button-link primary" href="{{ route('rentals.record.create', 'lease') }}">+ Lập hợp đồng</a>
        </div>
    </header>
    <div class="table-filter-bar">
        <input type="search" data-filter-search placeholder="Tìm nhanh phòng, người thuê, email...">
        <div class="filter-pills" role="group" aria-label="Lọc trạng thái hợp đồng">
            <button type="button" class="filter-pill is-active" data-filter-status="all">Tất cả</button>
            <button type="button" class="filter-pill" data-filter-status="active">Đang hiệu lực</button>
            <button type="button" class="filter-pill" data-filter-status="expiring">Sắp hết hạn</button>
            <button type="button" class="filter-pill" data-filter-status="settled">Đã thanh lý</button>
        </div>
        <span class="muted" data-filter-count></span>
    </div>
    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Phòng</th>
                    <th>Người thuê chính</th>
                    <th>Thời hạn</th>
                    <th>Tiền cọc · Số dư còn</th>
                    <th>Quy tắc cọc</th>
                    <th>Ở ghép</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($leases as $lease)
                    @php
                        $members = $leaseMembers->get($lease->id, collect());
                        $isSettled = $lease->settled_at !== null;
                        $isExpiring = !$isSettled && $lease->ends_on >= $today && $lease->ends_on <= today()->addDays(30)->toDateString();
                        $rowStatus = $isSettled ? 'settled' : ($isExpiring ? 'expiring' : 'active');
                    @endphp
                    <tr data-filter-row data-status="{{ $rowStatus }}">
                        <td>
                            <strong>{{ $roomNames[$lease->room_id] }}</strong>
                            @if($isSettled)
                                <span class="badge">Đã thanh lý</span>
                            @elseif($isExpiring)
                                <span class="badge attention">Sắp hết hạn</span>
                            @endif
                        </td>
                        <td>{{ $lease->tenant }}<small>{{ $lease->tenant_email ?: 'Chưa liên kết app' }}</small></td>
                        <td>{{ $lease->starts_on }}<small>đến {{ $lease->ends_on }}</small></td>
                        <td><strong>Còn {{ number_format($lease->deposit_balance ?? $lease->deposit, 0, ',', '.') }} ₫</strong><small>Cọc ban đầu: {{ number_format($lease->deposit, 0, ',', '.') }} ₫</small></td>
                        <td>
                            <small>{{ ($lease->allow_last_month_offset ?? true) ? 'Cấn trừ tháng cuối (báo trước '.($lease->move_out_notice_days ?? 30).' ngày)' : 'Không cấn trừ tháng cuối' }}</small>
                            <small>{{ ($lease->auto_offset_overdue ?? false) ? 'Tự trừ quá hạn sau '.($lease->overdue_offset_days ?? 10).' ngày' : 'Không tự trừ quá hạn' }}</small>
                        </td>
                        <td>{{ $members->filter(fn($member) => !$member->left_on && substr((string) $member->joined_on, 0, 10) <= $today)->count() }}</td>
                        <td>
                            <div class="table-actions">
                                <a class="button-link" href="{{ route('rentals.record.show', ['type' => 'lease', 'record' => $lease->id]) }}">Sổ cọc &amp; chi tiết</a>
                                @if(!$isSettled)
                                    <a class="button-link" href="{{ route('rentals.lease.checkout', $lease->id) }}">Trả phòng</a>
                                @endif
                                <a class="button-link" href="{{ route('rentals.record.edit', ['type' => 'lease', 'record' => $lease->id]) }}">Sửa</a>
                                <a class="button-link danger-link" href="{{ route('rentals.record.delete.confirm', ['type' => 'lease', 'record' => $lease->id]) }}">Xóa</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty">Chưa có hợp đồng.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
