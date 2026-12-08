{{-- Nội dung chi tiết riêng của Yêu cầu hợp đồng. --}}
@php
    $label = fn ($room) => $room->building.' · '.$room->code;
    $leaseLabel = fn ($lease) => $label($lease->room).' · '.$lease->tenant;
@endphp
<h3>{{ $record->request_type==='renew'?'Xin gia hạn':'Dự kiến trả phòng' }} · {{ $leaseLabel($record->lease) }}</h3><p>Người gửi: {{ $record->tenant?->full_name ?: 'Tài khoản đã xóa' }}</p><p>Ngày dự kiến: {{ $record->requested_date->format('Y-m-d') }} · Gửi lúc {{ $record->created_at }}</p><div class="record-description">{{ $record->note ?: 'Không có ghi chú.' }}</div><p>Trạng thái: {{ ['pending'=>'Chờ phản hồi','accepted'=>'Đã đồng ý','declined'=>'Đã từ chối'][$record->status] ?? $record->status }}</p>@if($record->owner_reply)<p>Phản hồi: {{ $record->owner_reply }}</p>@endif
