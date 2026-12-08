{{-- Trường biểu mẫu riêng của Lịch bảo trì. --}}
@php
    $roomLabel = fn ($room) => $room->building.' · '.$room->code;
    $leaseLabel = fn ($lease) => $roomLabel($lease->room).' · '.$lease->tenant;
@endphp
<h3>{{ $record ? 'Thông tin lịch bảo trì' : 'Tạo lịch bảo trì' }}</h3>@if($record)<p>Phòng: {{ $roomLabel($record->room) }} · Trạng thái: {{ $record->completed_at ? 'Đã hoàn tất '.$record->completed_at : 'Đang chờ' }}</p>@endif
        <form class="fields editor" method="post" action="{{ $record ? route('rentals.maintenance.update', $record->id) : route('rentals.maintenance.schedule') }}">@csrf @if($record) @method('PUT') @endif
            @if(!$record)<label>Phòng<select name="room_id">@foreach($rooms as $room)<option value="{{ $room->id }}">{{ $roomLabel($room) }}</option>@endforeach</select></label>@endif<label>Công việc<input name="description" value="{{ old('description', $record?->description) }}" maxlength="255" required></label><label>Ngày dự kiến<input type="date" name="scheduled_on" value="{{ old('scheduled_on', $record?->scheduled_on?->format('Y-m-d')) }}" required></label><div><button class="primary">{{ $record ? 'Lưu lịch' : 'Tạo lịch' }}</button></div>
        </form>
        @if($record && !$record->completed_at)<div class="row-actions"><form class="actions" method="post" action="{{ route('rentals.maintenance.finish', $record->id) }}">@csrf<label>Chi phí hoàn thành<input type="number" name="cost" value="0" min="0" required></label><button>Đánh dấu hoàn tất</button></form><form method="post" action="{{ route('rentals.maintenance.delete', $record->id) }}" data-confirm="Xóa lịch bảo trì này?">@csrf @method('DELETE')<button class="danger">Xóa lịch</button></form></div>@elseif($record)<p>Chi phí đã ghi nhận: {{ number_format($record->cost, 0, ',', '.') }} ₫</p>@endif
