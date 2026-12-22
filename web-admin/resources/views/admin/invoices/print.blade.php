{{-- Mẫu phiếu thu bản in / lưu PDF gọn sạch cho từng hóa đơn. --}}
@extends('layouts.admin')
@section('title', 'In phiếu thu #'.$record->id)
@section('body')
@php
    $payMethods = [
        'bank_transfer' => 'Chuyển khoản QR',
        'momo' => 'Ví MoMo',
        'vnpay' => 'VNPay QR',
        'zalopay' => 'ZaloPay',
        'deposit_offset' => 'Cấn trừ tiền cọc',
        'cash' => 'Tiền mặt / Chủ trọ xác nhận',
    ];
    $offsetAmount = (int) ($record->deposit_offset_amount ?? 0);
@endphp
<div class="print-page">
    <div class="print-actions no-print">
        <a class="button-link" href="{{ route('rentals.record.show', ['type' => 'invoice', 'record' => $record->id]) }}">← Chi tiết phiếu</a>
        <button type="button" class="primary" data-print-button>In / Lưu PDF</button>
    </div>

    <article class="receipt-sheet">
        <header class="receipt-header">
            <div>
                <span class="eyebrow">PHIẾU THU TIỀN PHÒNG TRỌ</span>
                <h1>Kỳ {{ $record->period->format('Y-m') }}</h1>
                <p class="muted">Mã phiếu: #{{ $record->id }} · Ngày in: {{ now()->format('d/m/Y H:i') }}</p>
            </div>
            <div class="receipt-status">
                @php($paymentPending = !$record->paid_at && $record->paid_by_user_id && $record->payment_method)
                <span class="badge {{ $record->paid_at ? 'active' : 'attention' }}">
                    {{ $record->paid_at ? 'ĐÃ THU' : ($paymentPending ? 'CHỜ CHỦ TRỌ XÁC NHẬN' : 'CHƯA THANH TOÁN') }}
                </span>
                <p class="muted">Hạn thanh toán: <strong>{{ $record->due_on->format('d/m/Y') }}</strong></p>
            </div>
        </header>

        <section class="receipt-meta">
            <div>
                <span>Phòng trọ</span>
                <strong>{{ $record->lease->room->building }} · {{ $record->lease->room->code }}</strong>
            </div>
            <div>
                <span>Khách thuê</span>
                <strong>{{ $record->lease->tenant }}</strong>
            </div>
            <div>
                <span>Thời hạn hợp đồng</span>
                <strong>{{ $record->lease->starts_on->format('d/m/Y') }} – {{ $record->lease->ends_on->format('d/m/Y') }}</strong>
            </div>
            <div>
                <span>Trạng thái thanh toán</span>
                <strong>
                    @if($record->paid_at)
                        Đã thu lúc {{ $record->paid_at->format('d/m/Y H:i') }} ({{ $payMethods[$record->payment_method] ?? ($record->payment_method ?: 'Tiền mặt') }})
                    @elseif($paymentPending)
                        Người thuê đã báo chuyển khoản · chờ chủ trọ xác nhận
                    @else
                        Chưa thanh toán
                    @endif
                </strong>
            </div>
        </section>

        <table class="receipt-table">
            <thead>
                <tr>
                    <th>Khoản mục</th>
                    <th>Chi tiết tính</th>
                    <th class="num">Thành tiền</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Tiền thuê phòng</td>
                    <td>Theo đơn giá hợp đồng</td>
                    <td class="num">{{ number_format($record->rent, 0, ',', '.') }} ₫</td>
                </tr>
                <tr>
                    <td>Tiền điện</td>
                    <td>{{ number_format($record->electricity) }} kWh × {{ number_format($record->lease->room->electricity_rate, 0, ',', '.') }} ₫/kWh</td>
                    <td class="num">{{ number_format($record->electricity_cost, 0, ',', '.') }} ₫</td>
                </tr>
                <tr>
                    <td>Tiền nước</td>
                    <td>{{ number_format($record->water) }} m³ × {{ number_format($record->lease->room->water_rate, 0, ',', '.') }} ₫/m³</td>
                    <td class="num">{{ number_format($record->water_cost, 0, ',', '.') }} ₫</td>
                </tr>
                <tr>
                    <td>Phí dịch vụ</td>
                    <td>Rác, vệ sinh, internet, gửi xe...</td>
                    <td class="num">{{ number_format($record->service_cost, 0, ',', '.') }} ₫</td>
                </tr>
                @if($offsetAmount > 0)
                    <tr>
                        <td>Cấn trừ tiền cọc</td>
                        <td>Khấu trừ trực tiếp từ số dư tiền cọc</td>
                        <td class="num">-{{ number_format($offsetAmount, 0, ',', '.') }} ₫</td>
                    </tr>
                @endif
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="2">TỔNG CỘNG PHẢI THANH TOÁN</th>
                    <th class="num receipt-grand-total">{{ number_format($netTotal, 0, ',', '.') }} ₫</th>
                </tr>
            </tfoot>
        </table>

        @if($record->payment_reference || $record->payment_note)
            <p class="receipt-note">
                @if($record->payment_reference) Mã giao dịch: <strong>{{ $record->payment_reference }}</strong>. @endif
                @if($record->payment_note) Ghi chú: {{ $record->payment_note }} @endif
            </p>
        @endif

        <footer class="receipt-signatures">
            <div>
                <strong>Người lập phiếu / Chủ trọ</strong>
                <p class="muted">(Ký và ghi rõ họ tên)</p>
            </div>
            <div>
                <strong>Người thuê phòng</strong>
                <p class="muted">(Ký xác nhận)</p>
            </div>
        </footer>
    </article>
</div>
@endsection
