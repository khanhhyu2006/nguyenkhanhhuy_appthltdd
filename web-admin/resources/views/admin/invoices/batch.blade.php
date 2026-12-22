{{-- Màn hình chốt chỉ số điện/nước hàng loạt và phát hành phiếu thu một chạm theo dãy trọ. --}}
@extends('admin.shell')
@section('title', 'Chốt điện nước hàng loạt')
@section('content')
@include('admin.partials.subtabs', ['group' => 'finance'])
<p class="back-link"><a href="{{ route('rentals.section', ['section' => 'invoices']) }}">← Quay lại danh sách phiếu thu</a></p>

<section class="panel operation-panel">
    <header>
        <div>
            <span class="eyebrow">CHỐT CHỈ SỐ HÀNG LOẠT</span>
            <h2>Chọn kỳ hóa đơn và dãy trọ</h2>
        </div>
    </header>
    <form class="search" method="get" action="{{ route('rentals.invoices.batch') }}">
        <label class="batch-filter-field">
            <span>Kỳ hóa đơn</span>
            <input type="month" name="period" value="{{ $period }}" required>
        </label>
        <label class="batch-filter-field">
            <span>Dãy trọ</span>
            <select name="building">
                <option value="">Tất cả dãy trọ</option>
                @foreach($buildings as $buildingName)
                    <option value="{{ $buildingName }}" @selected($building === $buildingName)>{{ $buildingName }}</option>
                @endforeach
            </select>
        </label>
        <button class="primary" type="submit">Tải danh sách phòng</button>
    </form>
</section>

<section class="panel operation-panel">
    <header>
        <div>
            <span class="eyebrow">KỲ {{ $period }} · {{ $building !== '' ? $building : 'TẤT CẢ DÃY TRỌ' }}</span>
            <h2>Bảng nhập điện nước & phát hành phiếu thu ({{ $leases->count() }} phòng đang thuê)</h2>
        </div>
        <div class="table-actions">
            <button type="button" class="secondary" data-batch-select-all>Chọn tất cả chưa lập</button>
            <button type="button" class="secondary" data-batch-clear-all>Bỏ chọn tất cả</button>
        </div>
    </header>

    @if($leases->isEmpty())
        <p class="empty">Không có hợp đồng đang hoạt động trong kỳ {{ $period }}{{ $building !== '' ? ' tại dãy '.$building : '' }}.</p>
    @else
        <form method="post" action="{{ route('rentals.invoices.batch.store') }}" data-batch-invoice-form>
            @csrf
            <input type="hidden" name="period" value="{{ $period }}">

            <div class="batch-toolbar">
                <label class="batch-due-field">
                    <span>Hạn thanh toán cho các phiếu phát hành</span>
                    <input type="date" name="due_on" value="{{ old('due_on', $dueOn) }}" required>
                </label>
                <p class="muted">Tiền phòng được tự động cộng theo đơn giá phòng; hệ thống cũng kiểm tra cấn trừ tiền cọc tháng cuối nếu đủ điều kiện.</p>
            </div>

            <div class="table-scroll">
                <table class="admin-table batch-table">
                    <thead>
                        <tr>
                            <th class="batch-check-col">Chọn</th>
                            <th>Phòng · người thuê</th>
                            <th>Giá phòng & đơn giá</th>
                            <th>Kỳ trước tham khảo</th>
                            <th>Số điện (kWh)</th>
                            <th>Số nước (m³)</th>
                            <th>Phí dịch vụ (₫)</th>
                            <th>Tạm tính & trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($leases as $index => $lease)
                            @php
                                $existing = $existingByLease->get($lease->id);
                                $previous = $previousByLease->get($lease->id);
                                $defaultElectricity = old("rows.$index.electricity", 0);
                                $defaultWater = old("rows.$index.water", 0);
                                $defaultService = old("rows.$index.service_cost", $previous?->service_cost ?? 0);
                                $wasSubmitted = old('rows') !== null;
                                $isSelected = ! $existing && ($wasSubmitted ? (bool) old("rows.$index.selected") : true);
                                $existingTotal = $existing
                                    ? max(0, ((int) $existing->rent + (int) $existing->electricity_cost + (int) $existing->water_cost + (int) $existing->service_cost) - (int) ($existing->deposit_offset_amount ?? 0))
                                    : 0;
                            @endphp
                            <tr
                                data-batch-row
                                data-rent="{{ (int) $lease->room->rent }}"
                                data-electricity-rate="{{ (int) $lease->room->electricity_rate }}"
                                data-water-rate="{{ (int) $lease->room->water_rate }}"
                                class="{{ $existing ? 'batch-row-billed' : '' }}"
                            >
                                <td class="batch-check-col">
                                    <input type="hidden" name="rows[{{ $index }}][lease_id]" value="{{ $lease->id }}">
                                    <input
                                        type="checkbox"
                                        name="rows[{{ $index }}][selected]"
                                        value="1"
                                        data-batch-checkbox
                                        aria-label="Chọn phòng {{ $lease->room->building }} {{ $lease->room->code }}"
                                        @checked($isSelected)
                                        @disabled((bool) $existing)
                                    >
                                </td>
                                <td>
                                    <strong>{{ $lease->room->building }} · {{ $lease->room->code }}</strong>
                                    <small>{{ $lease->tenant }}</small>
                                    <small>HĐ: {{ $lease->starts_on->format('Y-m-d') }} → {{ $lease->ends_on->format('Y-m-d') }}</small>
                                </td>
                                <td>
                                    <strong>{{ number_format($lease->room->rent, 0, ',', '.') }} ₫</strong>
                                    <small>Điện: {{ number_format($lease->room->electricity_rate, 0, ',', '.') }} ₫/kWh</small>
                                    <small>Nước: {{ number_format($lease->room->water_rate, 0, ',', '.') }} ₫/m³</small>
                                </td>
                                <td>
                                    @if($previous)
                                        <strong>{{ $previous->period->format('Y-m') }}</strong>
                                        <small>{{ number_format($previous->electricity) }} kWh · {{ number_format($previous->water) }} m³</small>
                                        <small>DV: {{ number_format($previous->service_cost, 0, ',', '.') }} ₫</small>
                                    @else
                                        <small>Chưa có kỳ trước</small>
                                    @endif
                                </td>
                                <td>
                                    @if($existing)
                                        <span>{{ number_format($existing->electricity) }} kWh</span>
                                    @else
                                        <input
                                            type="number"
                                            min="0"
                                            max="1000000"
                                            name="rows[{{ $index }}][electricity]"
                                            value="{{ $defaultElectricity }}"
                                            data-batch-electricity
                                            aria-label="Số điện phòng {{ $lease->room->code }}"
                                            required
                                        >
                                    @endif
                                </td>
                                <td>
                                    @if($existing)
                                        <span>{{ number_format($existing->water) }} m³</span>
                                    @else
                                        <input
                                            type="number"
                                            min="0"
                                            max="1000000"
                                            name="rows[{{ $index }}][water]"
                                            value="{{ $defaultWater }}"
                                            data-batch-water
                                            aria-label="Số nước phòng {{ $lease->room->code }}"
                                            required
                                        >
                                    @endif
                                </td>
                                <td>
                                    @if($existing)
                                        <span>{{ number_format($existing->service_cost, 0, ',', '.') }} ₫</span>
                                    @else
                                        <input
                                            type="number"
                                            min="0"
                                            max="1000000000"
                                            name="rows[{{ $index }}][service_cost]"
                                            value="{{ $defaultService }}"
                                            data-batch-service
                                            aria-label="Phí dịch vụ phòng {{ $lease->room->code }}"
                                            required
                                        >
                                    @endif
                                </td>
                                <td>
                                    @if($existing)
                                        <span class="badge active">Đã lập phiếu</span>
                                        <small>Tổng: {{ number_format($existingTotal, 0, ',', '.') }} ₫</small>
                                        <div class="table-actions" style="margin-top:6px;">
                                            <a class="button-link" href="{{ route('rentals.record.show', ['type' => 'invoice', 'record' => $existing->id]) }}">Chi tiết</a>
                                            <a class="button-link" href="{{ route('rentals.invoice.print', $existing->id) }}" target="_blank" rel="noopener">In phiếu</a>
                                        </div>
                                    @else
                                        <strong data-batch-row-total>{{ number_format($lease->room->rent, 0, ',', '.') }} ₫</strong>
                                        <small data-batch-row-breakdown>Chưa phát hành</small>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="batch-summary-bar">
                <div>
                    <span>Đã chọn: <strong data-batch-selected-count>0</strong> phòng</span>
                    <span> · Tổng tạm tính: <strong data-batch-grand-total>0 ₫</strong></span>
                </div>
                <button class="primary" type="submit" data-batch-submit>Phát hành phiếu thu đã chọn</button>
            </div>
        </form>
    @endif
</section>
@endsection
