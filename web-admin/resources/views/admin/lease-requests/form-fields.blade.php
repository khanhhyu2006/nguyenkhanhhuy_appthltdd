{{-- Trường biểu mẫu riêng của Yêu cầu hợp đồng. --}}
@php
    $roomLabel = fn ($room) => $room->building.' · '.$room->code;
    $leaseLabel = fn ($lease) => $roomLabel($lease->room).' · '.$lease->tenant;
@endphp
<h3>{{ $record->request_type === 'renew' ? 'Xin gia hạn' : 'Dự kiến trả phòng' }}</h3><p>{{ $leaseLabel($record->lease) }} · Người gửi {{ $record->tenant?->full_name ?? 'Tài khoản đã xóa' }}</p><p>Ngày dự kiến: {{ $record->requested_date->format('Y-m-d') }} · Gửi lúc {{ $record->created_at }}</p><div class="record-description">{{ $record->note ?: 'Không có ghi chú.' }}</div><p>Trạng thái: {{ ['pending' => 'Chờ phản hồi', 'accepted' => 'Đã đồng ý', 'declined' => 'Đã từ chối'][$record->status] ?? $record->status }}</p>@if($record->owner_reply)<p>Phản hồi trước: {{ $record->owner_reply }}</p>@endif
        @if($record->status === 'pending')<form class="fields editor" method="post" action="{{ route('rentals.lease-request.reply', $record->id) }}">@csrf<label class="wide">Phản hồi<textarea name="owner_reply" maxlength="1000" rows="4"></textarea></label><div class="row-actions"><button name="status" value="accepted">Đồng ý</button><button class="secondary" name="status" value="declined">Từ chối</button></div></form>@endif
