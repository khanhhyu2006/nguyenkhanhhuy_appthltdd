{{-- Nội dung chi tiết riêng của Yêu cầu sửa chữa. --}}
@php
    $label = fn ($room) => $room->building.' · '.$room->code;
    $leaseLabel = fn ($lease) => $label($lease->room).' · '.$lease->tenant;
@endphp
<h3>{{ $record->title }}</h3><p>Phòng: {{ $leaseLabel($record->lease) }} · Người gửi: {{ $record->tenant?->full_name ?: 'Tài khoản đã xóa' }}</p><p>Gửi lúc: {{ $record->created_at }}</p>
        <p>Lịch hẹn có mặt tại phòng: <strong>@if($record->preferred_date || $record->preferred_time_slot){{ $record->preferred_date?->format('d/m/Y') ?: 'Ngày linh hoạt' }}{{ $record->preferred_time_slot ? ' · '.$record->preferred_time_slot : '' }}@else Người thuê chưa hẹn khung giờ cụ thể @endif</strong></p>
        <div class="record-description">{{ $record->description }}</div><p>Trạng thái: {{ ['submitted'=>'Mới gửi','accepted'=>'Đã tiếp nhận','scheduled'=>'Thợ đang đến','completed'=>'Đã sửa xong'][$record->status] ?? $record->status }}</p>
