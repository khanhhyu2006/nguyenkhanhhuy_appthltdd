{{-- Nội dung chi tiết riêng của Lịch bảo trì. --}}
@php
    $label = fn ($room) => $room->building.' · '.$room->code;
    $leaseLabel = fn ($lease) => $label($lease->room).' · '.$lease->tenant;
@endphp
<h3>{{ $label($record->room) }} · {{ $record->description }}</h3><p>Ngày dự kiến: {{ $record->scheduled_on->format('Y-m-d') }}</p><p>Trạng thái: {{ $record->completed_at ? 'Hoàn tất '.$record->completed_at : 'Đang chờ' }}</p><p>Chi phí: {{ number_format($record->cost,0,',','.') }} ₫</p>
        @if(!$record->completed_at)<form class="actions" method="post" action="{{ route('rentals.maintenance.finish',$record->id) }}">@csrf<label>Chi phí hoàn tất<input type="number" name="cost" min="0" value="0" required></label><button>Đánh dấu hoàn tất</button></form>@endif
