{{-- Màn hình quản trị mục: repairs. --}}
@extends('admin.shell')
@section('title', $titles['repairs'])
@section('content')
@include('admin.partials.subtabs', ['group' => 'maintenance'])
<section class="panel operation-panel"><header><h2>Yêu cầu sửa chữa</h2></header><div class="table-scroll"><table class="admin-table"><thead><tr><th>Vấn đề</th><th>Phòng · hợp đồng</th><th>Người gửi</th><th>Lịch hẹn có mặt</th><th>Ngày gửi</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
@forelse($repairs as $repair)<tr><td><strong>{{ $repair->title }}</strong></td><td>{{ $leaseNames[$repair->lease_id] }}</td><td>{{ $repair->tenant_name ?: 'Tài khoản đã xóa' }}</td><td>@if($repair->preferred_date || $repair->preferred_time_slot)<span class="badge active">{{ $repair->preferred_date ? substr($repair->preferred_date,0,10) : 'Linh hoạt' }}{{ $repair->preferred_time_slot ? ' · '.$repair->preferred_time_slot : '' }}</span>@else<span class="muted">Chưa hẹn giờ</span>@endif</td><td>{{ $repair->created_at }}</td><td>{{ ['submitted'=>'Mới gửi','accepted'=>'Đã tiếp nhận','scheduled'=>'Thợ đang đến','completed'=>'Đã sửa xong'][$repair->status]??$repair->status }}</td><td><div class="table-actions"><a class="button-link" href="{{ route('rentals.record.show',['type'=>'repair','record'=>$repair->id]) }}">Chi tiết</a>@if($repair->status!=='completed')<a class="button-link" href="{{ route('rentals.record.edit',['type'=>'repair','record'=>$repair->id]) }}">Cập nhật</a>@endif</div></td></tr>
@empty<tr><td colspan="7" class="empty">Chưa có yêu cầu sửa chữa.</td></tr>@endforelse
</tbody></table></div><div class="pagination">{{ $repairs->links() }}</div></section>
@endsection
