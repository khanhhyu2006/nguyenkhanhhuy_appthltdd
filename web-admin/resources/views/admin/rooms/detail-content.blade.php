{{-- Nội dung chi tiết riêng của Phòng trọ. --}}
@php
    $label = fn ($room) => $room->building.' · '.$room->code;
    $leaseLabel = fn ($lease) => $label($lease->room).' · '.$lease->tenant;
@endphp
<h3>{{ $record->building }} · {{ $record->code }}</h3><p>Tiền phòng: {{ number_format($record->rent,0,',','.') }} ₫/tháng</p><p>Điện {{ number_format($record->electricity_rate) }} ₫/kWh · Nước {{ number_format($record->water_rate) }} ₫/m³</p><p>Wi-Fi: {{ $record->wifi_name ?: 'Chưa cập nhật' }}{{ $record->wifi_password ? ' · '.$record->wifi_password : '' }}</p><p>Liên hệ khẩn cấp: {{ $record->emergency_contact_name ?: 'Chưa cập nhật' }} {{ $record->emergency_phone }}</p><p>Hướng dẫn PCCC: {{ $record->fire_safety_notes ?: 'Chưa cập nhật' }}</p><p>Nội quy: {{ $record->house_rules ?: 'Chưa cập nhật' }}</p>
