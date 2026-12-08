{{-- Màn hình quản trị mục: rooms. --}}
@extends('admin.shell')
@section('title', $titles['rooms'])
@section('content')
<section class="panel operation-panel"><header><h2>Danh sách phòng</h2><a class="button-link primary" href="{{ route('rentals.record.create', 'room') }}">+ Thêm phòng</a></header>
<div class="table-scroll"><table class="admin-table"><thead><tr><th>Khu · phòng</th><th>Trạng thái</th><th>Người thuê</th><th>Tiền phòng</th><th>Giá điện · nước</th><th>Thao tác</th></tr></thead><tbody>
@forelse($rooms as $room) @php($lease = $occupied->get($room->id))
<tr><td><strong>{{ $roomNames[$room->id] }}</strong></td><td><span @class(['badge','active' => $lease,'attention' => $lease && $lease->ends_on <= today()->addDays(30)->toDateString()])>{{ !$lease ? 'Đang trống' : ($lease->ends_on <= today()->addDays(30)->toDateString() ? 'Sắp hết hợp đồng' : 'Đang ở') }}</span></td><td>{{ $lease?->tenant ?? '—' }}</td><td>{{ number_format($room->rent,0,',','.') }} ₫</td><td>{{ number_format($room->electricity_rate) }} · {{ number_format($room->water_rate) }} ₫</td><td><div class="table-actions"><a class="button-link" href="{{ route('rentals.record.show',['type'=>'room','record'=>$room->id]) }}">Chi tiết</a><a class="button-link" href="{{ route('rentals.record.edit',['type'=>'room','record'=>$room->id]) }}">Sửa</a><a class="button-link danger-link" href="{{ route('rentals.record.delete.confirm',['type'=>'room','record'=>$room->id]) }}">Xóa</a></div></td></tr>
@empty<tr><td colspan="6" class="empty">Chưa có phòng.</td></tr>@endforelse
</tbody></table></div></section>
@endsection
