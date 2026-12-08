{{-- Nội dung chi tiết riêng của Yêu cầu nhận hàng. --}}
@php
    $label = fn ($room) => $room->building.' · '.$room->code;
    $leaseLabel = fn ($lease) => $label($lease->room).' · '.$lease->tenant;
@endphp
<h3>Nhờ nhận hàng · {{ $record->lease->room->building }} · {{ $record->lease->room->code }}</h3><p>Người gửi: {{ $record->author?->full_name ?: 'Tài khoản đã xóa' }} · {{ $record->created_at }}</p><div class="record-description">{{ $record->description }}</div><p>Trạng thái: {{ ['open' => 'Đang chờ người nhận', 'claimed' => 'Đã có người nhận giúp', 'completed' => 'Đã hoàn tất', 'cancelled' => 'Đã hủy'][$record->status] ?? $record->status }}</p><p>Người nhận giúp: {{ $record->helper?->full_name ?: 'Chưa có' }}</p><p>Đã nhận lúc: {{ $record->claimed_at ?: '—' }} · Hoàn tất lúc: {{ $record->completed_at ?: '—' }}</p>
