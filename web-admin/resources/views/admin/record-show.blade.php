@extends('admin.shell')
@section('title', $title.' · Chi tiết')
@section('content')
@php
    $sections = ['room' => 'rooms', 'lease' => 'leases', 'tenant' => 'tenants', 'invoice' => 'invoices', 'maintenance' => 'maintenance', 'repair' => 'repairs', 'request' => 'requests', 'community' => 'community'];
    $section = $sections[$type];
    $label = fn ($room) => $room->building.' · '.$room->code;
    $leaseLabel = fn ($lease) => $label($lease->room).' · '.$lease->tenant;
    $editUrl = route('rentals.record.edit', ['type' => $type, 'record' => $record->id]);
    $deleteUrl = in_array($type, ['room', 'lease', 'invoice', 'maintenance'], true)
        ? route('rentals.record.delete.confirm', ['type' => $type, 'record' => $record->id]) : null;
@endphp
<p class="back-link"><a href="{{ route('rentals.section', ['section' => $section]) }}">← Quay lại danh sách</a></p>
<section class="panel operation-panel record-page">
    <header><div><span class="eyebrow">CHI TIẾT BẢN GHI #{{ $record->id }}</span><h2>{{ $title }}</h2></div>
        <div class="table-actions">
            @if(in_array($type, ['room','lease','tenant','invoice','maintenance'], true) && !($type==='invoice' && $record->paid_at) && !($type==='maintenance' && $record->completed_at))<a class="button-link primary" href="{{ $editUrl }}">Sửa</a>@endif
            @if($deleteUrl)<a class="button-link danger-link" href="{{ $deleteUrl }}">Xóa</a>@endif
            @if(($type === 'repair' && $record->status !== 'completed') || ($type === 'request' && $record->status === 'pending') || ($type === 'community' && $record->status === 'pending'))<a class="button-link primary" href="{{ $editUrl }}">{{ $type==='request'?'Phản hồi':($type==='community'?'Duyệt tin':'Cập nhật trạng thái') }}</a>@endif
        </div>
    </header>
    <div class="record-form">
    @if($type === 'room')
        <h3>{{ $record->building }} · {{ $record->code }}</h3><p>Tiền phòng: {{ number_format($record->rent,0,',','.') }} ₫/tháng</p><p>Điện {{ number_format($record->electricity_rate) }} ₫/kWh · Nước {{ number_format($record->water_rate) }} ₫/m³</p><p>Wi-Fi: {{ $record->wifi_name ?: 'Chưa cập nhật' }}{{ $record->wifi_password ? ' · '.$record->wifi_password : '' }}</p><p>Liên hệ khẩn cấp: {{ $record->emergency_contact_name ?: 'Chưa cập nhật' }} {{ $record->emergency_phone }}</p><p>Hướng dẫn PCCC: {{ $record->fire_safety_notes ?: 'Chưa cập nhật' }}</p><p>Nội quy: {{ $record->house_rules ?: 'Chưa cập nhật' }}</p>
    @elseif(in_array($type, ['lease','tenant'], true))
        <h3>{{ $leaseLabel($record) }}</h3><p>Người thuê chính: {{ $record->tenant }}</p><p>Thời hạn: {{ $record->starts_on->format('Y-m-d') }} – {{ $record->ends_on->format('Y-m-d') }}</p><p>Tiền cọc: {{ number_format($record->deposit,0,',','.') }} ₫</p><p>Tài khoản app: {{ $record->tenantUser?->email ?: 'Chưa liên kết' }}</p><h3>Thành viên ở ghép</h3>
        @forelse($record->members as $member)<p>{{ $member->full_name }} · {{ $member->email ?: 'Chưa có email' }} · {{ $member->joined_on?->format('Y-m-d') }}{{ $member->left_on ? ' → đã rời '.$member->left_on->format('Y-m-d') : ' → đang ở' }}</p>@empty<p>Chưa có thành viên.</p>@endforelse
    @elseif($type === 'invoice')
        <h3>Kỳ {{ $record->period->format('Y-m') }} · {{ $leaseLabel($record->lease) }}</h3><p>Hạn thanh toán: {{ $record->due_on->format('Y-m-d') }} · {{ $record->paid_at ? 'Đã thu '.$record->paid_at : 'Chưa thanh toán' }}</p><p>Tiền phòng: {{ number_format($record->rent,0,',','.') }} ₫</p><p>Điện: {{ number_format($record->electricity) }} kWh · {{ number_format($record->electricity_cost,0,',','.') }} ₫</p><p>Nước: {{ number_format($record->water) }} m³ · {{ number_format($record->water_cost,0,',','.') }} ₫</p><p>Phí dịch vụ: {{ number_format($record->service_cost,0,',','.') }} ₫</p><h3>Tổng: {{ number_format($record->rent+$record->electricity_cost+$record->water_cost+$record->service_cost,0,',','.') }} ₫</h3>
        @if(!$record->paid_at)<form method="post" action="{{ route('rentals.paid',$record->id) }}">@csrf<button class="primary">Xác nhận đã thu</button></form>@endif
    @elseif($type === 'maintenance')
        <h3>{{ $label($record->room) }} · {{ $record->description }}</h3><p>Ngày dự kiến: {{ $record->scheduled_on->format('Y-m-d') }}</p><p>Trạng thái: {{ $record->completed_at ? 'Hoàn tất '.$record->completed_at : 'Đang chờ' }}</p><p>Chi phí: {{ number_format($record->cost,0,',','.') }} ₫</p>
        @if(!$record->completed_at)<form class="actions" method="post" action="{{ route('rentals.maintenance.finish',$record->id) }}">@csrf<label>Chi phí hoàn tất<input type="number" name="cost" min="0" value="0" required></label><button>Đánh dấu hoàn tất</button></form>@endif
    @elseif($type === 'repair')
        <h3>{{ $record->title }}</h3><p>Phòng: {{ $leaseLabel($record->lease) }} · Người gửi: {{ $record->tenant?->full_name ?: 'Tài khoản đã xóa' }}</p><p>Gửi lúc: {{ $record->created_at }}</p><div class="record-description">{{ $record->description }}</div><p>Trạng thái: {{ ['submitted'=>'Mới gửi','accepted'=>'Đã tiếp nhận','scheduled'=>'Thợ đang đến','completed'=>'Đã sửa xong'][$record->status] ?? $record->status }}</p>
    @elseif($type === 'request')
        <h3>{{ $record->request_type==='renew'?'Xin gia hạn':'Dự kiến trả phòng' }} · {{ $leaseLabel($record->lease) }}</h3><p>Người gửi: {{ $record->tenant?->full_name ?: 'Tài khoản đã xóa' }}</p><p>Ngày dự kiến: {{ $record->requested_date->format('Y-m-d') }} · Gửi lúc {{ $record->created_at }}</p><div class="record-description">{{ $record->note ?: 'Không có ghi chú.' }}</div><p>Trạng thái: {{ ['pending'=>'Chờ phản hồi','accepted'=>'Đã đồng ý','declined'=>'Đã từ chối'][$record->status] ?? $record->status }}</p>@if($record->owner_reply)<p>Phản hồi: {{ $record->owner_reply }}</p>@endif
    @elseif($type === 'community')
        <h3>{{ $record->title }}</h3><p>{{ $record->kind }} · {{ $record->lease->room->building }} · {{ $record->lease->room->code }} · {{ $record->author?->full_name }}</p><div class="record-description">{{ $record->body }}</div><p>Giá: {{ $record->price === null ? 'Không đặt giá' : ($record->price===0?'Miễn phí':number_format($record->price,0,',','.').' ₫') }}</p><p>Trạng thái: {{ ['pending'=>'Chờ duyệt','active'=>'Đang hiển thị','rejected'=>'Đã từ chối','closed'=>'Đã đóng'][$record->status] ?? $record->status }}</p>
        @if($record->images->isNotEmpty())<div class="post-images">@foreach($record->images as $img)<a href="{{ route('api.v1.community-images.show',['token'=>$img->token]) }}" target="_blank" rel="noopener"><img src="{{ route('api.v1.community-images.show',['token'=>$img->token]) }}" alt="{{ $record->title }}"></a>@endforeach</div>@endif
    @endif
    </div>
</section>
@endsection
