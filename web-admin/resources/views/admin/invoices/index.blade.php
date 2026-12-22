{{-- Màn hình quản trị mục: invoices. --}}
@extends('admin.shell')
@section('title', $titles['invoices'])
@section('content')
@include('admin.partials.subtabs', ['group' => 'finance'])
<section class="panel operation-panel" data-table-filter>
    <header>
        <h2>Phiếu thu và công nợ</h2>
        <div class="table-actions">
            <a class="button-link" href="{{ route('rentals.reports.index') }}">Xuất CSV</a>
            <a class="button-link" href="{{ route('rentals.invoices.batch') }}">+ Chốt điện nước hàng loạt</a>
            <a class="button-link primary" href="{{ route('rentals.record.create', 'invoice') }}">+ Lập phiếu thu</a>
        </div>
    </header>
    <div class="table-filter-bar">
        <input type="search" data-filter-search placeholder="Tìm nhanh kỳ, phòng, khách thuê, mã GD...">
        <div class="filter-pills" role="group" aria-label="Lọc trạng thái phiếu thu">
            <button type="button" class="filter-pill is-active" data-filter-status="all">Tất cả</button>
            <button type="button" class="filter-pill" data-filter-status="overdue">Quá hạn</button>
            <button type="button" class="filter-pill" data-filter-status="unpaid">Chưa thu</button>
            <button type="button" class="filter-pill" data-filter-status="pending_confirmation">Chờ xác nhận</button>
            <button type="button" class="filter-pill" data-filter-status="paid">Đã thu</button>
        </div>
        <span class="muted" data-filter-count></span>
    </div>
    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Kỳ · phòng</th>
                    <th>Tiền phòng</th>
                    <th>Điện</th>
                    <th>Nước</th>
                    <th>Dịch vụ</th>
                    <th>Tổng tiền</th>
                    <th>Hạn · trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($invoices as $invoice)
                    @php
                        $payMethods = ['bank_transfer' => 'Chuyển khoản QR', 'momo' => 'Ví MoMo', 'vnpay' => 'VNPay QR', 'zalopay' => 'ZaloPay', 'deposit_offset' => 'Cấn trừ tiền cọc', 'cash' => 'Tiền mặt'];
                        $isPaid = $invoice->paid_at !== null;
                        $isPendingConfirmation = !$isPaid && $invoice->paid_by_user_id !== null && $invoice->payment_method !== null;
                        $isOverdue = !$isPaid && $invoice->due_on < $today;
                        $rowStatus = $isPaid ? 'paid' : ($isPendingConfirmation ? 'pending_confirmation' : ($isOverdue ? 'overdue' : 'unpaid'));
                    @endphp
                    <tr data-filter-row data-status="{{ $rowStatus }}">
                        <td><strong>{{ substr($invoice->period, 0, 7) }}</strong><small>{{ $leaseNames[$invoice->lease_id] }}</small></td>
                        <td>{{ number_format($invoice->rent, 0, ',', '.') }} ₫</td>
                        <td>{{ number_format($invoice->electricity) }} kWh · {{ number_format($invoice->electricity_cost, 0, ',', '.') }} ₫</td>
                        <td>{{ number_format($invoice->water) }} m³ · {{ number_format($invoice->water_cost, 0, ',', '.') }} ₫</td>
                        <td>
                            {{ number_format($invoice->service_cost, 0, ',', '.') }} ₫
                            @if(($invoice->deposit_offset_amount ?? 0) > 0)
                                <small>Đã trừ cọc: -{{ number_format($invoice->deposit_offset_amount, 0, ',', '.') }} ₫</small>
                            @endif
                        </td>
                        <td><strong>{{ number_format($invoice->total, 0, ',', '.') }} ₫</strong></td>
                        <td>
                            <span @class(['badge', 'active' => $isPaid, 'attention' => $isOverdue])>
                                {{ $isPaid ? 'Đã thu' : ($isPendingConfirmation ? 'Chờ xác nhận' : ($isOverdue ? 'Quá hạn' : 'Chưa thu')) }}
                            </span>
                            <small>Hạn: {{ $invoice->due_on }}@if(($isPaid || $isPendingConfirmation) && $invoice->payment_method) · {{ $payMethods[$invoice->payment_method] ?? $invoice->payment_method }}@endif</small>
                            @if($isPendingConfirmation)<small>Người báo đã chuyển: {{ $invoice->payment_submitter_name ?: 'Người thuê' }}</small>@endif
                            @if($invoice->payment_reference)<small>Mã GD: {{ $invoice->payment_reference }}</small>@endif
                        </td>
                        <td>
                            <div class="table-actions">
                                <a class="button-link" href="{{ route('rentals.record.show', ['type' => 'invoice', 'record' => $invoice->id]) }}">Chi tiết</a>
                                <a class="button-link" href="{{ route('rentals.invoice.print', $invoice->id) }}" target="_blank" rel="noopener">In phiếu</a>
                                @if(!$isPaid)
                                    @if($isPendingConfirmation)
                                        <form method="post" action="{{ route('rentals.paid', $invoice->id) }}" data-confirm="Chỉ xác nhận nếu bạn đã kiểm tra và nhận đủ tiền.">@csrf<button class="primary">Xác nhận đã nhận tiền</button></form>
                                    @endif
                                    <a class="button-link" href="{{ route('rentals.record.edit', ['type' => 'invoice', 'record' => $invoice->id]) }}">Sửa</a>
                                    <a class="button-link danger-link" href="{{ route('rentals.record.delete.confirm', ['type' => 'invoice', 'record' => $invoice->id]) }}">Xóa</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty">Chưa có phiếu thu.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
