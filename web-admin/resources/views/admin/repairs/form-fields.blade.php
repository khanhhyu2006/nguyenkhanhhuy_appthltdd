{{-- Trường biểu mẫu riêng của Yêu cầu sửa chữa. --}}
@php
    $roomLabel = fn ($room) => $room->building.' · '.$room->code;
    $leaseLabel = fn ($lease) => $roomLabel($lease->room).' · '.$lease->tenant;
@endphp
<h3>{{ $record->title }}</h3><p>Phòng: {{ $leaseLabel($record->lease) }}</p><p>Người gửi: {{ $record->tenant?->full_name ?? 'Tài khoản đã xóa' }} · {{ $record->created_at }}</p>
        <p>Lịch hẹn có mặt tại phòng: <strong>@if($record->preferred_date || $record->preferred_time_slot){{ $record->preferred_date?->format('d/m/Y') ?: 'Ngày linh hoạt' }}{{ $record->preferred_time_slot ? ' · '.$record->preferred_time_slot : '' }}@else Chưa hẹn khung giờ cụ thể @endif</strong></p>
        <div class="record-description">{{ $record->description }}</div><p>Trạng thái: {{ ['submitted' => 'Mới gửi', 'accepted' => 'Đã tiếp nhận', 'scheduled' => 'Thợ đang đến', 'completed' => 'Đã sửa xong'][$record->status] ?? $record->status }}</p>
        @if($record->status !== 'completed')<form method="post" action="{{ route('rentals.repair.advance', $record->id) }}">@csrf<input type="hidden" name="status" value="{{ $record->status }}"><button class="primary">{{ ['submitted' => 'Tiếp nhận', 'accepted' => 'Báo thợ đang đến', 'scheduled' => 'Xác nhận đã sửa'][$record->status] }}</button></form>@endif
