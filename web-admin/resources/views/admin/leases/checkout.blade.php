{{-- Màn hình quyết toán trả phòng & thanh lý hợp đồng (Check-out Settlement). --}}
@extends('admin.shell')
@section('title', 'Quyết toán trả phòng')
@section('content')
@php
    $assetConditionLabels = ['new' => 'Mới 100%', 'good' => 'Tốt', 'fair' => 'Trầy xước nhẹ', 'damaged' => 'Hư hỏng'];
@endphp
<p class="back-link"><a href="{{ route('rentals.record.show', ['type' => 'lease', 'record' => $record->id]) }}">← Quay lại chi tiết hợp đồng</a></p>

<section class="panel operation-panel record-page">
    <header>
        <div>
            <span class="eyebrow">THANH LÝ HỢP ĐỒNG #{{ $record->id }}</span>
            <h2>{{ $record->room->building }} · {{ $record->room->code }} · {{ $record->tenant }}</h2>
        </div>
        <span class="badge {{ $record->settled_at ? 'active' : '' }}">
            {{ $record->settled_at ? 'Đã quyết toán' : 'Đang hiệu lực' }}
        </span>
    </header>

    <div class="record-form">
        <div class="metrics" style="margin-bottom:0;">
            <div class="panel metric">
                <strong>{{ number_format((int) $record->deposit_balance, 0, ',', '.') }} ₫</strong>
                Số dư tiền cọc hiện tại
            </div>
            <div class="panel metric">
                <strong>{{ number_format($unpaidTotal, 0, ',', '.') }} ₫</strong>
                Công nợ hóa đơn chưa thu ({{ $unpaidInvoices->count() }} phiếu)
            </div>
            <div class="panel metric">
                <strong>{{ number_format((int) $record->room->electricity_rate, 0, ',', '.') }} ₫/kWh</strong>
                Đơn giá điện
            </div>
            <div class="panel metric">
                <strong>{{ number_format((int) $record->room->water_rate, 0, ',', '.') }} ₫/m³</strong>
                Đơn giá nước
            </div>
        </div>

        @if($record->room->assets->isNotEmpty())
            <div>
                <h3>Đối chiếu tài sản / nội thất bàn giao trong phòng</h3>
                <div class="table-scroll" style="margin-top:8px;">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Tên tài sản</th>
                                <th>Số lượng</th>
                                <th>Tình trạng bàn giao</th>
                                <th>Giá trị ước tính</th>
                                <th>Ghi chú</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($record->room->assets as $asset)
                                <tr>
                                    <td><strong>{{ $asset->name }}</strong></td>
                                    <td>{{ $asset->quantity }}</td>
                                    <td>{{ $assetConditionLabels[$asset->condition] ?? $asset->condition }}</td>
                                    <td>{{ number_format((int) $asset->estimated_value, 0, ',', '.') }} ₫</td>
                                    <td>{{ $asset->note ?: '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @if($record->settled_at !== null && is_array($record->settlement_summary))
            @php($sum = $record->settlement_summary)
            <div class="invoice-preview">
                <h4>Hợp đồng đã quyết toán trả phòng vào {{ $record->settled_at->format('d/m/Y H:i') }}</h4>
                <div class="invoice-preview-row"><span>Ngày trả phòng</span><strong>{{ $sum['checkout_date'] ?? '' }}</strong></div>
                <div class="invoice-preview-row"><span>Nợ hóa đơn cũ</span><strong>{{ number_format((int) ($sum['unpaid_invoices_total'] ?? 0), 0, ',', '.') }} ₫</strong></div>
                <div class="invoice-preview-row"><span>Điện/nước chốt cuối + vệ sinh + hư hại</span><strong>{{ number_format((int) (($sum['electricity_cost'] ?? 0) + ($sum['water_cost'] ?? 0) + ($sum['cleaning_fee'] ?? 0) + ($sum['damage_fee'] ?? 0)), 0, ',', '.') }} ₫</strong></div>
                <div class="invoice-preview-row"><span>Đã khấu trừ từ tiền cọc</span><strong>-{{ number_format((int) ($sum['deducted_from_deposit'] ?? 0), 0, ',', '.') }} ₫</strong></div>
                <div class="invoice-preview-row invoice-preview-total"><span>Hoàn trả cho khách</span><strong>{{ number_format((int) ($sum['refund_to_tenant'] ?? 0), 0, ',', '.') }} ₫</strong></div>
                <div class="invoice-preview-row"><span>Khách cần đóng thêm</span><strong>{{ number_format((int) ($sum['tenant_owes'] ?? 0), 0, ',', '.') }} ₫</strong></div>
            </div>
        @else
            <form
                class="fields editor"
                method="post"
                action="{{ route('rentals.lease.checkout.store', $record->id) }}"
                data-checkout-form
                data-deposit-balance="{{ (int) $record->deposit_balance }}"
                data-unpaid-total="{{ $unpaidTotal }}"
                data-electricity-rate="{{ (int) $record->room->electricity_rate }}"
                data-water-rate="{{ (int) $record->room->water_rate }}"
            >
                @csrf
                <label>
                    Ngày trả phòng thực tế
                    <input type="date" name="checkout_date" value="{{ old('checkout_date', today()->toDateString()) }}" required>
                </label>
                <label>
                    Số điện chốt cuối chưa lập phiếu (kWh)
                    <input type="number" name="final_electricity" min="0" max="1000000" value="{{ old('final_electricity', 0) }}" required>
                </label>
                <label>
                    Số nước chốt cuối chưa lập phiếu (m³)
                    <input type="number" name="final_water" min="0" max="1000000" value="{{ old('final_water', 0) }}" required>
                </label>
                <label>
                    Phí vệ sinh trả phòng (₫)
                    <input type="number" name="cleaning_fee" min="0" max="100000000" value="{{ old('cleaning_fee', 0) }}" required>
                </label>
                <label>
                    Phí hư hại / khấu hao tài sản (₫)
                    <input type="number" name="damage_fee" min="0" max="100000000" value="{{ old('damage_fee', 0) }}" required>
                </label>
                <label>
                    Ghi chú biên bản bàn giao
                    <input name="note" maxlength="500" value="{{ old('note') }}" placeholder="Ví dụ: Đã bàn giao đủ 2 bộ chìa khóa, phòng sạch sẽ">
                </label>

                @if($record->tenantUser)
                    <label class="wide" style="display:flex;align-items:center;gap:10px;font-weight:650;">
                        <input type="checkbox" name="deactivate_account" value="1" style="width:18px;height:18px;" checked>
                        Khóa tài khoản đăng nhập ứng dụng ({{ $record->tenantUser->email }}) sau khi trả phòng (nếu không còn hợp đồng hiệu lực khác)
                    </label>
                @endif

                <div class="wide invoice-preview">
                    <h4>Bảng quyết toán tạm tính</h4>
                    <div class="invoice-preview-row"><span>Số dư tiền cọc hiện có</span><strong data-co-deposit>{{ number_format((int) $record->deposit_balance, 0, ',', '.') }} ₫</strong></div>
                    <div class="invoice-preview-row"><span>Nợ hóa đơn cũ</span><strong>-{{ number_format($unpaidTotal, 0, ',', '.') }} ₫</strong></div>
                    <div class="invoice-preview-row"><span>Điện/nước chốt cuối + vệ sinh + hư hại</span><strong data-co-extras>0 ₫</strong></div>
                    <div class="invoice-preview-row invoice-preview-total"><span>Chủ trọ hoàn lại cho khách</span><strong data-co-refund>0 ₫</strong></div>
                    <div class="invoice-preview-row"><span>Hoặc khách cần đóng thêm</span><strong data-co-owes>0 ₫</strong></div>
                </div>

                <div class="wide">
                    <button class="primary" type="submit">Xác nhận quyết toán & thanh lý hợp đồng</button>
                </div>
            </form>
        @endif
    </div>
</section>
@endsection
