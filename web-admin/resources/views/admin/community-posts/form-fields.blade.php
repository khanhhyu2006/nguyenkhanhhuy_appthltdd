{{-- Trường biểu mẫu riêng của Tin cộng đồng. --}}
@php
    $roomLabel = fn ($room) => $room->building.' · '.$room->code;
    $leaseLabel = fn ($lease) => $roomLabel($lease->room).' · '.$lease->tenant;
@endphp
<h3>{{ $record->title }}</h3><p>{{ $record->kind }} · {{ $record->lease->room->building }} · {{ $record->lease->room->code }} · {{ $record->author?->full_name }}</p><div class="record-description">{{ $record->body }}</div>@if($record->price !== null)<p>Giá: {{ $record->price === 0 ? 'Miễn phí' : number_format($record->price, 0, ',', '.').' ₫' }}</p>@endif<p>Trạng thái: {{ ['pending' => 'Chờ duyệt', 'active' => 'Đang hiển thị', 'rejected' => 'Đã từ chối', 'closed' => 'Đã đóng'][$record->status] ?? $record->status }}</p>
        @if($record->images->isNotEmpty())<div class="post-images">@foreach($record->images as $img)<a href="{{ route('api.v1.community-images.show', ['token' => $img->token]) }}" target="_blank" rel="noopener"><img src="{{ route('api.v1.community-images.show', ['token' => $img->token]) }}" alt="{{ $record->title }}"></a>@endforeach</div>@endif
        @if($record->status === 'pending')<form class="fields editor" method="post" action="{{ route('rentals.community.moderate', $record->id) }}">@csrf<label class="wide">Ghi chú<input name="moderation_note" maxlength="500"></label><div class="row-actions"><button name="status" value="active">Duyệt tin</button><button class="secondary" name="status" value="rejected">Từ chối</button></div></form>@endif
