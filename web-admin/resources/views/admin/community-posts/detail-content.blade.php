{{-- Nội dung chi tiết riêng của Tin cộng đồng. --}}
@php
    $label = fn ($room) => $room->building.' · '.$room->code;
    $leaseLabel = fn ($lease) => $label($lease->room).' · '.$lease->tenant;
@endphp
<h3>{{ $record->title }}</h3><p>{{ $record->kind }} · {{ $record->lease->room->building }} · {{ $record->lease->room->code }} · {{ $record->author?->full_name }}</p><div class="record-description">{{ $record->body }}</div><p>Giá: {{ $record->price === null ? 'Không đặt giá' : ($record->price===0?'Miễn phí':number_format($record->price,0,',','.').' ₫') }}</p><p>Trạng thái: {{ ['pending'=>'Chờ duyệt','active'=>'Đang hiển thị','rejected'=>'Đã từ chối','closed'=>'Đã đóng'][$record->status] ?? $record->status }}</p>
        @if($record->images->isNotEmpty())<div class="post-images">@foreach($record->images as $img)<a href="{{ route('api.v1.community-images.show',['token'=>$img->token]) }}" target="_blank" rel="noopener"><img src="{{ route('api.v1.community-images.show',['token'=>$img->token]) }}" alt="{{ $record->title }}"></a>@endforeach</div>@endif
        <h3>Người quan tâm ({{ $record->members->count() }})</h3>@forelse($record->members as $member)<p>{{ $member->user?->full_name ?: 'Tài khoản đã xóa' }} · {{ $member->user?->email ?: 'Không có email' }}</p>@empty<p>Chưa có người quan tâm tin này.</p>@endforelse
