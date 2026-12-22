{{-- Nội dung chi tiết riêng của Hợp đồng thuê. --}}
@php
    $label = fn ($room) => $room->building.' · '.$room->code;
    $leaseLabel = fn ($lease) => $label($lease->room).' · '.$lease->tenant;
@endphp
@php
            $unpaidInvoices = $record->invoices->whereNull('paid_at');
            $txTypes = ['initial' => 'Nhận cọc ban đầu', 'last_month_offset' => 'Cấn trừ tháng cuối', 'overdue_auto_offset' => 'Tự động trừ quá hạn', 'manual_offset' => 'Cấn trừ hóa đơn', 'deduction' => 'Khấu trừ thiệt hại', 'top_up' => 'Bổ sung tiền cọc', 'refund' => 'Hoàn trả cọc'];
        @endphp
        <h3>{{ $leaseLabel($record) }}</h3><p>Người thuê chính: {{ $record->tenant }}</p><p>Thời hạn: {{ $record->starts_on->format('Y-m-d') }} – {{ $record->ends_on->format('Y-m-d') }}</p>
        <p>Tiền cọc ban đầu: <strong>{{ number_format($record->deposit,0,',','.') }} ₫</strong> · Số dư cọc còn lại: <strong>{{ number_format($record->deposit_balance ?? $record->deposit,0,',','.') }} ₫</strong></p>
        <p class="muted">Quy tắc cọc: {{ $record->allow_last_month_offset ? 'Được cấn trừ tháng cuối khi báo nghỉ trước '.$record->move_out_notice_days.' ngày' : 'Không áp dụng cấn trừ tháng cuối' }} · {{ $record->auto_offset_overdue ? 'Tự động trừ dần cọc nếu trễ hạn quá '.$record->overdue_offset_days.' ngày' : 'Không tự động trừ cọc khi quá hạn' }}</p>
        <p>Tài khoản ứng dụng: {{ $record->tenantUser?->email ?: 'Chưa liên kết' }}</p>
        <div class="table-actions">
            <a class="button-link primary" href="{{ route('rentals.lease.checkout', $record->id) }}">
                {{ $record->settled_at ? 'Xem biên bản quyết toán trả phòng' : 'Quyết toán & trả phòng' }}
            </a>
            <a class="button-link" href="{{ route('rentals.residents.index') }}">Quản lý CCCD & tạm trú</a>
        </div>
        @if($record->settled_at !== null && is_array($record->settlement_summary))
            @php($sum = $record->settlement_summary)
            <div class="invoice-preview">
                <h4>Đã thanh lý hợp đồng lúc {{ $record->settled_at->format('d/m/Y H:i') }}</h4>
                <div class="invoice-preview-row"><span>Ngày trả phòng</span><strong>{{ $sum['checkout_date'] ?? '' }}</strong></div>
                <div class="invoice-preview-row"><span>Đã khấu trừ từ tiền cọc</span><strong>-{{ number_format((int) ($sum['deducted_from_deposit'] ?? 0), 0, ',', '.') }} ₫</strong></div>
                <div class="invoice-preview-row"><span>Đã hoàn trả tiền cọc</span><strong>{{ number_format((int) ($sum['refund_to_tenant'] ?? 0), 0, ',', '.') }} ₫</strong></div>
                <div class="invoice-preview-row"><span>Khách đóng thêm</span><strong>{{ number_format((int) ($sum['tenant_owes'] ?? 0), 0, ',', '.') }} ₫</strong></div>
            </div>
        @endif
        <h3>Sổ cái biến động tiền cọc (Deposit Ledger)</h3>
        @if(($record->deposit_balance ?? 0) > 0 && $unpaidInvoices->isNotEmpty())
            <form class="fields editor" method="post" action="{{ route('rentals.deposit.offset', $record->id) }}">@csrf
                <label>Phiếu thu cần cấn trừ<select name="invoice_id" required>@foreach($unpaidInvoices as $inv)@php($rem = max(0, $inv->rent + $inv->electricity_cost + $inv->water_cost + $inv->service_cost - ($inv->deposit_offset_amount ?? 0)))<option value="{{ $inv->id }}">Kỳ {{ $inv->period->format('Y-m') }} · Còn {{ number_format($rem,0,',','.') }} ₫ (hạn {{ $inv->due_on->format('d/m/Y') }})</option>@endforeach</select></label>
                <label>Loại cấn trừ<select name="type" required><option value="last_month_offset">Cấn trừ tháng cuối (báo nghỉ trước hạn)</option><option value="overdue_auto_offset">Cấn trừ do quá hạn thanh toán</option><option value="manual_offset">Cấn trừ trực tiếp vào hóa đơn</option></select></label>
                <label>Số tiền cấn trừ (để trống = trừ tối đa có thể)<input type="number" name="amount" min="1" max="{{ $record->deposit_balance }}" placeholder="Tối đa {{ number_format($record->deposit_balance,0,',','.') }} ₫"></label>
                <label>Lý do gửi thông báo cho người thuê<input name="reason" maxlength="500" value="Cấn trừ tiền cọc vào phiếu thu theo thỏa thuận." required></label>
                <div><button class="primary">Thực hiện cấn trừ cọc</button></div>
            </form>
        @endif
        <form class="fields editor" method="post" action="{{ route('rentals.deposit.adjust', $record->id) }}">@csrf
            <label>Điều chỉnh sổ cọc<select name="type" required><option value="deduction">Khấu trừ thiệt hại / sửa chữa</option><option value="refund">Hoàn trả cọc khi trả phòng</option><option value="top_up">Bổ sung thêm tiền cọc</option></select></label>
            <label>Số tiền (₫)<input type="number" name="amount" min="1" required></label>
            <label class="wide">Lý do biến động (hiển thị minh bạch trên ứng dụng người thuê)<input name="reason" maxlength="500" placeholder="Ví dụ: Hoàn trả cọc còn lại sau khi kiểm tra bàn giao phòng" required></label>
            <div><button>Ghi nhận biến động cọc</button></div>
        </form>
        <div class="table-scroll"><table class="admin-table"><thead><tr><th>Thời gian</th><th>Loại giao dịch</th><th>Biến động</th><th>Số dư sau GD</th><th>Lý do</th></tr></thead><tbody>
        @forelse($record->depositTransactions as $tx)
            <tr><td>{{ $tx->created_at }}</td><td>{{ $txTypes[$tx->type] ?? $tx->type }}</td><td><strong>{{ $tx->amount >= 0 ? '+' : '' }}{{ number_format($tx->amount,0,',','.') }} ₫</strong></td><td>{{ number_format($tx->balance_after,0,',','.') }} ₫</td><td>{{ $tx->reason }}</td></tr>
        @empty<tr><td colspan="5" class="empty">Chưa có biến động tiền cọc.</td></tr>@endforelse
        </tbody></table></div>
        <h3>Thành viên ở ghép</h3>
        @forelse($record->members as $member)<p>{{ $member->full_name }} · {{ $member->email ?: 'Chưa có email' }} · {{ $member->joined_on?->format('Y-m-d') }}{{ $member->left_on ? ' → đã rời '.$member->left_on->format('Y-m-d') : ' → đang ở' }}</p>@empty<p>Chưa có thành viên.</p>@endforelse
        <h3>Hồ sơ CCCD & khai báo tạm trú</h3>
        @forelse($record->residentProfiles as $profile)
            <p>{{ $profile->full_name }} · CCCD {{ $profile->cccd_number }} · {{ $profile->residence_status === 'declared' ? 'Đã khai báo' : ($profile->residence_status === 'expired' ? 'Hết hạn' : 'Chờ khai báo') }}{{ $profile->residence_expires_on ? ' (hạn '.$profile->residence_expires_on->format('d/m/Y').')' : '' }}</p>
        @empty
            <p>Chưa có hồ sơ CCCD nào gắn với hợp đồng này.</p>
        @endforelse
