{{-- Trường biểu mẫu riêng của Phiếu thu. --}}
@php
    $roomLabel = fn ($room) => $room->building.' · '.$room->code;
    $leaseLabel = fn ($lease) => $roomLabel($lease->room).' · '.$lease->tenant;
@endphp
@php
            $selectedLeaseId = old('lease_id', $record?->lease_id ?? $leases->first()?->id);
            $selectedLeaseObj = $leases->firstWhere('id', (int) $selectedLeaseId) ?? $leases->first();
            $initRent = (int) ($selectedLeaseObj?->room?->rent ?? $record?->rent ?? 0);
            $initElectricRate = (int) ($selectedLeaseObj?->room?->electricity_rate ?? 0);
            $initWaterRate = (int) ($selectedLeaseObj?->room?->water_rate ?? 0);
            $initElectric = (int) old('electricity', $record?->electricity ?? 0);
            $initWater = (int) old('water', $record?->water ?? 0);
            $initService = (int) old('service_cost', $record?->service_cost ?? 0);
            $initElectricCost = $initElectric * $initElectricRate;
            $initWaterCost = $initWater * $initWaterRate;
            $initTotal = $initRent + $initElectricCost + $initWaterCost + $initService;
            $selectedPeriod = old('period', $record?->period?->format('Y-m') ?? today()->format('Y-m'));
            $periodOptions = collect(range(-24, 24))->map(fn ($offset) => today()->startOfMonth()->addMonths($offset));
        @endphp
        <h3>Phiếu {{ $record ? '#'.$record->id : 'mới' }}</h3>
        @if($record)<p>Hợp đồng: {{ $leaseLabel($record->lease) }} · Trạng thái: {{ $record->paid_at ? 'Đã thu '.$record->paid_at : 'Chưa thu' }}</p>@endif
        <form class="fields editor" data-invoice-form method="post" action="{{ $record ? route('rentals.invoice.update', $record->id) : route('rentals.invoice') }}">@csrf @if($record) @method('PUT') @endif
            <label class="wide">Hợp đồng · phòng (đã gắn sẵn giá phòng)
                <select name="lease_id" required>
                    @foreach($leases as $lease)
                        <option value="{{ $lease->id }}"
                            data-rent="{{ $lease->room->rent }}"
                            data-electricity-rate="{{ $lease->room->electricity_rate }}"
                            data-water-rate="{{ $lease->room->water_rate }}"
                            @selected((int) $selectedLeaseId === (int) $lease->id)>
                            {{ $leaseLabel($lease) }} · Phòng {{ number_format($lease->room->rent, 0, ',', '.') }} ₫/tháng (Điện {{ number_format($lease->room->electricity_rate, 0, ',', '.') }} ₫ · Nước {{ number_format($lease->room->water_rate, 0, ',', '.') }} ₫)
                        </option>
                    @endforeach
                </select>
            </label>
            <label>Kỳ thu<select name="period" required>
                @foreach($periodOptions as $periodOption)
                    <option value="{{ $periodOption->format('Y-m') }}" @selected($periodOption->format('Y-m') === $selectedPeriod)>
                        Tháng {{ $periodOption->month }} năm {{ $periodOption->year }}
                    </option>
                @endforeach
            </select></label>
            <label>Hạn thanh toán<input type="date" name="due_on" value="{{ old('due_on', $record?->due_on?->format('Y-m-d') ?? today()->addDays(5)->toDateString()) }}" required></label>
            <label>Điện tiêu thụ (kWh)<input type="number" name="electricity" value="{{ old('electricity', $record?->electricity ?? 0) }}" min="0" step="1" required></label>
            <label>Nước tiêu thụ (m³)<input type="number" name="water" value="{{ old('water', $record?->water ?? 0) }}" min="0" step="1" required></label>
            <label>Phí dịch vụ (₫)<input type="number" name="service_cost" value="{{ old('service_cost', $record?->service_cost ?? 0) }}" min="0" step="1" required></label>
            <label>Giá phòng tự động cộng vào phiếu<input type="text" data-preview-rent-input value="{{ number_format($initRent, 0, ',', '.') }} ₫" readonly></label>
            <div class="wide invoice-preview">
                <h4>Tạm tính phiếu thanh toán (tự động cộng giá phòng)</h4>
                <div class="invoice-preview-row"><span>Tiền phòng (lấy sẵn từ phòng)</span><strong data-preview-rent>{{ number_format($initRent, 0, ',', '.') }} ₫</strong></div>
                <div class="invoice-preview-row"><span data-preview-electric-label>Tiền điện ({{ $initElectric }} kWh × {{ number_format($initElectricRate, 0, ',', '.') }} ₫)</span><strong data-preview-electric>{{ number_format($initElectricCost, 0, ',', '.') }} ₫</strong></div>
                <div class="invoice-preview-row"><span data-preview-water-label>Tiền nước ({{ $initWater }} m³ × {{ number_format($initWaterRate, 0, ',', '.') }} ₫)</span><strong data-preview-water>{{ number_format($initWaterCost, 0, ',', '.') }} ₫</strong></div>
                <div class="invoice-preview-row"><span>Phí dịch vụ</span><strong data-preview-service>{{ number_format($initService, 0, ',', '.') }} ₫</strong></div>
                <div class="invoice-preview-row invoice-preview-total"><span>Tổng cộng thanh toán</span><strong data-preview-total>{{ number_format($initTotal, 0, ',', '.') }} ₫</strong></div>
            </div>
            <div><button class="primary">{{ $record ? 'Lưu phiếu thu' : 'Tạo phiếu thu' }}</button></div>
        </form>
        @if($record && !$record->paid_at)<div class="row-actions"><form method="post" action="{{ route('rentals.paid', $record->id) }}">@csrf<button>Xác nhận đã thu</button></form><form method="post" action="{{ route('rentals.invoice.delete', $record->id) }}" data-confirm="Xóa phiếu chưa thanh toán?">@csrf @method('DELETE')<button class="danger">Xóa phiếu</button></form></div>@elseif($record)<p class="muted">Phiếu đã thanh toán được khóa để giữ lịch sử.</p>@endif
