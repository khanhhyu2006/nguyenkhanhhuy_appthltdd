{{-- Màn hình quản trị mục: requests. --}}
@extends('admin.shell')
@section('title', $titles['requests'])
@section('content')
@include('admin.partials.subtabs', ['group' => 'leases'])
<section class="panel operation-panel"><header><h2>Yêu cầu gia hạn / trả phòng</h2></header><div class="table-scroll"><table class="admin-table"><thead><tr><th>Yêu cầu</th><th>Người thuê · phòng</th><th>Ngày dự kiến</th><th>Ngày gửi</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
@forelse($leaseRequests as $item)<tr><td>{{ $item->request_type==='renew'?'Xin gia hạn':'Dự kiến trả phòng' }}</td><td><strong>{{ $item->tenant }}</strong><small>{{ $item->building }} · {{ $item->code }}</small></td><td>{{ $item->requested_date }}</td><td>{{ $item->created_at }}</td><td>{{ ['pending'=>'Chờ phản hồi','accepted'=>'Đã đồng ý','declined'=>'Đã từ chối'][$item->status]??$item->status }}</td><td><div class="table-actions"><a class="button-link" href="{{ route('rentals.record.show',['type'=>'request','record'=>$item->id]) }}">Chi tiết</a>@if($item->status==='pending')<a class="button-link" href="{{ route('rentals.record.edit',['type'=>'request','record'=>$item->id]) }}">Phản hồi</a>@endif</div></td></tr>
@empty<tr><td colspan="6" class="empty">Chưa có yêu cầu.</td></tr>@endforelse
</tbody></table></div><div class="pagination">{{ $leaseRequests->links() }}</div></section>
@endsection
