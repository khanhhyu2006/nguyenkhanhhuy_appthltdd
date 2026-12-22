{{-- Nội dung chi tiết riêng của Phòng trọ và danh mục tài sản bàn giao. --}}
@php
    $conditionLabels = ['new' => 'Mới 100%', 'good' => 'Tốt', 'fair' => 'Trầy xước nhẹ', 'damaged' => 'Hư hỏng'];
@endphp
<h3>{{ $record->building }} · {{ $record->code }}</h3>
<p>Tiền phòng: {{ number_format($record->rent,0,',','.') }} ₫/tháng</p>
<p>Điện {{ number_format($record->electricity_rate) }} ₫/kWh · Nước {{ number_format($record->water_rate) }} ₫/m³</p>
<p>Wi-Fi: {{ $record->wifi_name ?: 'Chưa cập nhật' }}{{ $record->wifi_password ? ' · '.$record->wifi_password : '' }}</p>
<p>Liên hệ khẩn cấp: {{ $record->emergency_contact_name ?: 'Chưa cập nhật' }} {{ $record->emergency_phone }}</p>
<p>Hướng dẫn PCCC: {{ $record->fire_safety_notes ?: 'Chưa cập nhật' }}</p>
<p>Nội quy: {{ $record->house_rules ?: 'Chưa cập nhật' }}</p>

<div class="member-line">
    <h3>Tài sản & nội thất bàn giao ({{ $record->assets->count() }} mục)</h3>
    <a class="button-link primary" href="{{ route('rentals.room.assets.create', $record->id) }}">+ Thêm tài sản</a>
</div>

<div class="table-scroll">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Tài sản</th>
                <th>Số lượng</th>
                <th>Tình trạng</th>
                <th>Giá trị ước tính</th>
                <th>Thao tác</th>
            </tr>
        </thead>
        <tbody>
            @forelse($record->assets as $asset)
                <tr>
                    <td>
                        <strong>{{ $asset->name }}</strong>
                        @if($asset->note)<small>{{ $asset->note }}</small>@endif
                    </td>
                    <td>{{ $asset->quantity }}</td>
                    <td>{{ $conditionLabels[$asset->condition] ?? $asset->condition }}</td>
                    <td>{{ number_format((int) $asset->estimated_value, 0, ',', '.') }} ₫</td>
                    <td>
                        <div class="table-actions">
                            <a class="button-link" href="{{ route('rentals.room.assets.edit', ['room' => $record->id, 'asset' => $asset->id]) }}">Sửa</a>
                            <a class="button-link danger-link" href="{{ route('rentals.room.assets.delete.confirm', ['room' => $record->id, 'asset' => $asset->id]) }}">Xóa</a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty">Chưa có tài sản nào được ghi nhận cho phòng này.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
