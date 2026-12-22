{{-- Nội dung chi tiết riêng của Phiếu thu. --}}
@php
    $label = fn ($room) => $room->building.' · '.$room->code;
    $leaseLabel = fn ($lease) => $label($lease->room).' · '.$lease->tenant;
@endphp
@php
            $payMethods = ['bank_transfer' => 'Chuyển khoản QR', 'momo' => 'Ví MoMo', 'vnpay' => 'VNPay QR', 'zalopay' => 'ZaloPay', 'deposit_offset' => 'Cấn trừ tiền cọc', 'cash' => 'Tiền mặt / Chủ trọ xác nhận'];
            $grossTotal = $record->rent + $record->electricity_cost + $record->water_cost + $record->service_cost;
            $offsetAmount = (int) ($record->deposit_offset_amount ?? 0);
            $netTotal = max(0, $grossTotal - $offsetAmount);
        @endphp
        @php($paymentPending = !$record->paid_at && $record->paid_by_user_id && $record->payment_method)
        <h3>Kỳ {{ $record->period->format('Y-m') }} · {{ $leaseLabel($record->lease) }}</h3><p>Hạn thanh toán: {{ $record->due_on->format('Y-m-d') }} · {{ $record->paid_at ? 'Đã thu lúc '.$record->paid_at : ($paymentPending ? 'Người thuê báo đã chuyển · đang chờ bạn xác nhận' : 'Chưa thanh toán') }}</p>
        @if($paymentPending)
            <section class="invoice-preview">
                <h4>Người thuê đã báo chuyển khoản — cần kiểm tra trước khi xác nhận</h4>
                <p>Phương thức: <strong>{{ $payMethods[$record->payment_method] ?? $record->payment_method }}</strong></p>
                <p>Mã giao dịch: <strong>{{ $record->payment_reference ?: 'Chưa cung cấp' }}</strong></p>
                <p>Người gửi báo: {{ $record->paidBy?->full_name ?? 'Tài khoản người thuê' }} · {{ $record->updated_at->format('d/m/Y H:i') }}</p>
                @if($record->payment_note)<p>Ghi chú: {{ $record->payment_note }}</p>@endif
            </section>
        @endif
        @if($record->paid_at)
            <p>Phương thức: <strong>{{ $payMethods[$record->payment_method] ?? ($record->payment_method ?: 'Chủ trọ xác nhận') }}</strong>@if($record->payment_reference) · Mã giao dịch: <strong>{{ $record->payment_reference }}</strong>@endif</p>
            @if($record->paidBy)<p>Người thanh toán qua app: {{ $record->paidBy->full_name }} ({{ $record->paidBy->email }})</p>@endif
            @if($record->payment_note)<p>Ghi chú thanh toán: {{ $record->payment_note }}</p>@endif
        @endif
        <p>Tiền phòng: {{ number_format($record->rent,0,',','.') }} ₫</p><p>Điện: {{ number_format($record->electricity) }} kWh · {{ number_format($record->electricity_cost,0,',','.') }} ₫</p><p>Nước: {{ number_format($record->water) }} m³ · {{ number_format($record->water_cost,0,',','.') }} ₫</p><p>Phí dịch vụ: {{ number_format($record->service_cost,0,',','.') }} ₫</p>
        @if($offsetAmount > 0)<p><strong>Đã cấn trừ từ tiền cọc: -{{ number_format($offsetAmount,0,',','.') }} ₫</strong></p>@endif
        <h3>Còn phải thanh toán: {{ number_format($netTotal,0,',','.') }} ₫</h3>
        @if(!$record->paid_at)
            <form method="post" action="{{ route('rentals.paid',$record->id) }}" data-confirm="Chỉ xác nhận nếu bạn đã kiểm tra và nhận đủ tiền.">@csrf<button class="primary">Xác nhận đã nhận tiền</button></form>
            @if(!$paymentPending && ($record->lease->deposit_balance ?? 0) > 0)
                <form class="fields editor" method="post" action="{{ route('rentals.deposit.offset', $record->lease_id) }}">@csrf
                    <input type="hidden" name="invoice_id" value="{{ $record->id }}">
                    <label>Cấn trừ từ tiền cọc (số dư {{ number_format($record->lease->deposit_balance,0,',','.') }} ₫)<select name="type"><option value="last_month_offset">Cấn trừ tháng cuối</option><option value="overdue_auto_offset">Cấn trừ quá hạn</option><option value="manual_offset">Cấn trừ thủ công</option></select></label>
                    <label>Số tiền cấn trừ (để trống = tối đa)<input type="number" name="amount" min="1" max="{{ $record->lease->deposit_balance }}"></label>
                    <label class="wide">Lý do gửi khách<input name="reason" maxlength="500" value="Cấn trừ tiền cọc vào phiếu thu kỳ {{ $record->period->format('Y-m') }}." required></label>
                    <div><button>Cấn trừ cọc vào phiếu này</button></div>
                </form>
            @endif
        @endif
