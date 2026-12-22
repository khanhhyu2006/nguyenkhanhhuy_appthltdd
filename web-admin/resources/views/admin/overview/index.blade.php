{{-- Màn hình quản trị mục: overview (Dashboard Doanh thu - Công nợ - Tỷ lệ lấp đầy & Xuất báo cáo CSV). --}}
@extends('admin.shell')
@section('title', $titles['overview'])
@section('content')
<div class="quick-strip">
    <a class="button-link primary" href="{{ route('rentals.invoices.batch') }}">+ Chốt điện nước hàng loạt</a>
    <a class="button-link" href="{{ route('rentals.record.create', 'lease') }}">+ Lập hợp đồng thuê</a>
    <a class="button-link" href="{{ route('rentals.announcements.create') }}">+ Đăng thông báo dãy trọ</a>
    <a class="button-link" href="{{ route('rentals.reports.index') }}">Xuất báo cáo CSV</a>
</div>

<div class="metrics">
    <div class="panel metric">
        <strong>{{ $occupied->count() }}/{{ $rooms->count() }} ({{ $occupancyRate }}%)</strong>
        Tỷ lệ lấp đầy phòng
    </div>
    <div class="panel metric">
        <strong>{{ number_format($collected, 0, ',', '.') }} ₫</strong>
        Doanh thu đã thu tháng này
    </div>
    <div class="panel metric">
        <strong>{{ number_format($unpaidAmount, 0, ',', '.') }} ₫</strong>
        Công nợ chưa thu ({{ $invoices->whereNull('paid_at')->count() }} phiếu)
    </div>
    <div class="panel metric">
        <strong>{{ number_format($totalDepositHeld, 0, ',', '.') }} ₫</strong>
        Tổng tiền cọc đang giữ
    </div>
</div>

@php
    $counts = $adminCounts ?? [];
    $todoItems = array_values(array_filter([
        ($counts['overdue_invoices'] ?? 0) > 0 ? ['count' => $counts['overdue_invoices'], 'label' => 'Phiếu thu đã quá hạn thanh toán', 'href' => route('rentals.section', ['section' => 'invoices', 'filter' => 'overdue']), 'urgent' => true] : null,
        (($counts['unpaid_invoices'] ?? 0) > 0 && ($counts['overdue_invoices'] ?? 0) === 0) ? ['count' => $counts['unpaid_invoices'], 'label' => 'Phiếu thu chưa thanh toán', 'href' => route('rentals.section', ['section' => 'invoices', 'filter' => 'unpaid']), 'urgent' => false] : null,
        ($counts['pending_repairs'] ?? 0) > 0 ? ['count' => $counts['pending_repairs'], 'label' => 'Yêu cầu báo hỏng cần tiếp nhận / xử lý', 'href' => route('rentals.section', ['section' => 'repairs']), 'urgent' => true] : null,
        ($counts['pending_requests'] ?? 0) > 0 ? ['count' => $counts['pending_requests'], 'label' => 'Đề nghị gia hạn / trả phòng chờ duyệt', 'href' => route('rentals.section', ['section' => 'requests']), 'urgent' => false] : null,
        ($counts['pending_community'] ?? 0) > 0 ? ['count' => $counts['pending_community'], 'label' => 'Tin ở ghép / sang nhượng chờ duyệt', 'href' => route('rentals.section', ['section' => 'community']), 'urgent' => false] : null,
        ($counts['pending_residents'] ?? 0) > 0 ? ['count' => $counts['pending_residents'], 'label' => 'Hồ sơ CCCD chưa hoàn tất tạm trú', 'href' => route('rentals.residents.index', ['status' => 'pending']), 'urgent' => false] : null,
    ]));
@endphp

<section class="panel operation-panel">
    <header>
        <div>
            <span class="eyebrow">CÔNG VIỆC CẦN XỬ LÝ HÔM NAY</span>
            <h2>Danh sách đầu việc ưu tiên</h2>
        </div>
    </header>
    @if($todoItems === [])
        <p class="status" style="margin:14px 16px;">Tất cả đều ổn — hiện không có đầu việc tồn đọng nào cần xử lý gấp.</p>
    @else
        <div class="todo-grid">
            @foreach($todoItems as $todo)
                <a class="todo-card {{ $todo['urgent'] ? 'urgent' : '' }}" href="{{ $todo['href'] }}">
                    <strong>{{ $todo['count'] }}</strong>
                    <span>{{ $todo['label'] }} →</span>
                </a>
            @endforeach
        </div>
    @endif
</section>

<section class="panel operation-panel">
    <header>
        <div>
            <span class="eyebrow">BIỂU ĐỒ TÀI CHÍNH 6 THÁNG GẦN ĐÂY</span>
            <h2>Doanh thu đã thu vs. Công nợ chưa thu</h2>
        </div>
        <div class="table-actions">
            <a class="button-link" href="{{ route('rentals.invoices.batch') }}">+ Chốt điện nước hàng loạt</a>
            <a class="button-link primary" href="{{ route('rentals.reports.index') }}">Xuất báo cáo CSV</a>
        </div>
    </header>

    <div class="chart-legend">
        <span><i class="legend-dot collected"></i> Đã thu</span>
        <span><i class="legend-dot unpaid"></i> Chưa thu / công nợ</span>
        <span class="muted">Thực thu sau bảo trì tháng này: <strong>{{ number_format($collected - $maintenanceCost, 0, ',', '.') }} ₫</strong></span>
    </div>

    <div class="revenue-chart" role="region" aria-label="Biểu đồ doanh thu và công nợ 6 tháng">
        @foreach($monthlyStats as $stat)
            <div class="chart-col">
                <div class="chart-bars">
                    <div class="chart-bar collected" style="height: {{ max($stat['collected'] > 0 ? 6 : 0, $stat['collected_pct']) }}%" title="Đã thu {{ $stat['month'] }}: {{ number_format($stat['collected'], 0, ',', '.') }} ₫"></div>
                    <div class="chart-bar unpaid" style="height: {{ max($stat['unpaid'] > 0 ? 6 : 0, $stat['unpaid_pct']) }}%" title="Chưa thu {{ $stat['month'] }}: {{ number_format($stat['unpaid'], 0, ',', '.') }} ₫"></div>
                </div>
                <strong>{{ $stat['label'] }}</strong>
                <small>{{ number_format($stat['collected'], 0, ',', '.') }} ₫</small>
                @if($stat['unpaid'] > 0)
                    <small class="chart-unpaid-text">Nợ {{ number_format($stat['unpaid'], 0, ',', '.') }} ₫</small>
                @endif
            </div>
        @endforeach
    </div>
</section>

<section class="panel operation-panel">
    <header>
        <div>
            <span class="eyebrow">NHẮC NHỞ SẮP ĐẾN HẠN</span>
            <h2>Hợp đồng sắp hết hạn trong 30 ngày ({{ $expiringLeases->count() }})</h2>
        </div>
        @if($pendingResidencesCount > 0)
            <a class="button-link" href="{{ route('rentals.residents.index') }}">{{ $pendingResidencesCount }} hồ sơ chờ khai báo tạm trú</a>
        @endif
    </header>
    @if($expiringLeases->isEmpty())
        <p class="empty">Không có hợp đồng nào sắp hết hạn trong 30 ngày tới.</p>
    @else
        <div class="table-scroll">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Phòng · Khách thuê</th>
                        <th>Ngày kết thúc</th>
                        <th>Số dư cọc</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($expiringLeases as $lease)
                        <tr>
                            <td><strong>{{ $roomNames[$lease->room_id] ?? 'Phòng' }}</strong><small>{{ $lease->tenant }}</small></td>
                            <td>{{ $lease->ends_on }}</td>
                            <td>{{ number_format((int) ($lease->deposit_balance ?? $lease->deposit), 0, ',', '.') }} ₫</td>
                            <td>
                                <div class="table-actions">
                                    <a class="button-link" href="{{ route('rentals.record.show', ['type' => 'lease', 'record' => $lease->id]) }}">Chi tiết</a>
                                    <a class="button-link primary" href="{{ route('rentals.lease.checkout', $lease->id) }}">Quyết toán trả phòng</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

<section class="panel operation-panel">
    <header><h2>Các nhóm quản lý chính</h2></header>
    <div class="admin-shortcuts">
        @foreach([
            ['Phòng & Tài sản', 'Phòng trọ, đơn giá và bàn giao nội thất', route('rentals.section', ['section' => 'rooms'])],
            ['Hợp đồng & Cư dân', 'Hợp đồng, sổ cọc, người thuê, CCCD & trả phòng', route('rentals.section', ['section' => 'leases'])],
            ['Hóa đơn & Thu tiền', 'Chốt điện nước hàng loạt, phiếu thu & báo cáo CSV', route('rentals.section', ['section' => 'invoices'])],
            ['Bảo trì & Sửa chữa', 'Yêu cầu báo hỏng có lịch hẹn & bảo trì định kỳ', route('rentals.section', ['section' => 'repairs'])],
            ['Cộng đồng & Thông báo', 'Gửi thông báo dãy trọ, duyệt tin pass đồ & nhận hộ', route('rentals.announcements.index')],
            ['Nhật ký quản trị', 'Tra cứu lịch sử thao tác và đối soát thay đổi', route('rentals.audit-logs.index')],
        ] as [$label, $description, $href])
            <a href="{{ $href }}"><strong>{{ $label }}</strong><span>{{ $description }}</span></a>
        @endforeach
    </div>
</section>
@endsection
