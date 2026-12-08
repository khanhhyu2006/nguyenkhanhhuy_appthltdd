@extends('admin.shell')
@section('title', $titles[$section])
@section('content')
@php
    $roomNames = $rooms->mapWithKeys(fn ($room) => [$room->id => $room->building.' · '.$room->code]);
    $leaseNames = $leases->mapWithKeys(fn ($lease) => [$lease->id => $roomNames[$lease->room_id].' · '.$lease->tenant]);
    $today = today()->toDateString();
    $occupied = $leases->filter(fn ($lease) => $lease->starts_on <= $today && $lease->ends_on >= $today)->keyBy('room_id');
@endphp

@if($section === 'overview')
<div class="metrics">
    <div class="panel metric"><strong>{{ $occupied->count() }}/{{ $rooms->count() }}</strong>Phòng đang ở</div>
    <div class="panel metric"><strong>{{ $invoices->whereNull('paid_at')->count() }}</strong>Phiếu chưa thu</div>
    <div class="panel metric"><strong>{{ number_format($collected, 0, ',', '.') }} ₫</strong>Đã thu tháng này</div>
    <div class="panel metric"><strong>{{ number_format($collected - $maintenanceCost, 0, ',', '.') }} ₫</strong>Thực thu sau chi bảo trì tháng này</div>
</div>
<section class="panel operation-panel"><header><h2>Các khu vực quản lý</h2></header><div class="admin-shortcuts">
    @foreach([['rooms','Phòng trọ','Danh sách phòng và thông tin an toàn'],['tenants','Người thuê','Tài khoản được liên kết'],['leases','Hợp đồng','Thời hạn thuê và tiền cọc'],['invoices','Hóa đơn & công nợ','Phiếu thu theo từng kỳ'],['maintenance','Bảo trì','Lịch và chi phí bảo trì'],['repairs','Sửa chữa','Theo dõi yêu cầu sửa chữa'],['requests','Yêu cầu gia hạn','Phản hồi đề nghị người thuê'],['community','Cộng đồng','Kiểm duyệt tin cư dân']] as [$key,$label,$description])
        <a href="{{ route('rentals.section', ['section' => $key]) }}"><strong>{{ $label }}</strong><span>{{ $description }}</span></a>
    @endforeach
</div></section>
@endif

@if($section === 'rooms')
<section class="panel operation-panel"><header><h2>Danh sách phòng</h2><a class="button-link primary" href="{{ route('rentals.record.create', 'room') }}">+ Thêm phòng</a></header>
<div class="table-scroll"><table class="admin-table"><thead><tr><th>Khu · phòng</th><th>Trạng thái</th><th>Người thuê</th><th>Tiền phòng</th><th>Giá điện · nước</th><th>Thao tác</th></tr></thead><tbody>
@forelse($rooms as $room) @php($lease = $occupied->get($room->id))
<tr><td><strong>{{ $roomNames[$room->id] }}</strong></td><td><span @class(['badge','active' => $lease,'attention' => $lease && $lease->ends_on <= today()->addDays(30)->toDateString()])>{{ !$lease ? 'Đang trống' : ($lease->ends_on <= today()->addDays(30)->toDateString() ? 'Sắp hết hợp đồng' : 'Đang ở') }}</span></td><td>{{ $lease?->tenant ?? '—' }}</td><td>{{ number_format($room->rent,0,',','.') }} ₫</td><td>{{ number_format($room->electricity_rate) }} · {{ number_format($room->water_rate) }} ₫</td><td><div class="table-actions"><a class="button-link" href="{{ route('rentals.record.show',['type'=>'room','record'=>$room->id]) }}">Chi tiết</a><a class="button-link" href="{{ route('rentals.record.edit',['type'=>'room','record'=>$room->id]) }}">Sửa</a><a class="button-link danger-link" href="{{ route('rentals.record.delete.confirm',['type'=>'room','record'=>$room->id]) }}">Xóa</a></div></td></tr>
@empty<tr><td colspan="6" class="empty">Chưa có phòng.</td></tr>@endforelse
</tbody></table></div></section>
@endif

@if($section === 'leases')
<section class="panel operation-panel"><header><h2>Danh sách hợp đồng</h2><a class="button-link primary" href="{{ route('rentals.record.create','lease') }}">+ Lập hợp đồng</a></header>
<div class="table-scroll"><table class="admin-table"><thead><tr><th>Phòng</th><th>Người thuê chính</th><th>Thời hạn</th><th>Tiền cọc</th><th>Người ở ghép</th><th>Thao tác</th></tr></thead><tbody>
@forelse($leases as $lease) @php($members=$leaseMembers->get($lease->id,collect()))
<tr><td><strong>{{ $roomNames[$lease->room_id] }}</strong></td><td>{{ $lease->tenant }}<small>{{ $lease->tenant_email ?: 'Chưa liên kết app' }}</small></td><td>{{ $lease->starts_on }}<small>đến {{ $lease->ends_on }}</small></td><td>{{ number_format($lease->deposit,0,',','.') }} ₫</td><td>{{ $members->filter(fn($member)=>!$member->left_on && substr((string)$member->joined_on,0,10)<=$today)->count() }}</td><td><div class="table-actions"><a class="button-link" href="{{ route('rentals.record.show',['type'=>'lease','record'=>$lease->id]) }}">Chi tiết</a><a class="button-link" href="{{ route('rentals.record.edit',['type'=>'lease','record'=>$lease->id]) }}">Sửa</a><a class="button-link danger-link" href="{{ route('rentals.record.delete.confirm',['type'=>'lease','record'=>$lease->id]) }}">Xóa</a></div></td></tr>
@empty<tr><td colspan="6" class="empty">Chưa có hợp đồng.</td></tr>@endforelse
</tbody></table></div></section>
@endif

@if($section === 'tenants')
<section class="panel operation-panel"><header><h2>Danh sách người thuê</h2><span>Chọn một người để xem hợp đồng và cập nhật tài khoản app.</span></header>
<div class="table-scroll"><table class="admin-table"><thead><tr><th>Người thuê</th><th>Phòng</th><th>Vai trò</th><th>Thời gian</th><th>Email app</th><th>Thao tác</th></tr></thead><tbody>
@forelse($leases as $lease)
<tr><td><strong>{{ $lease->tenant }}</strong></td><td>{{ $roomNames[$lease->room_id] }}</td><td>Người thuê chính</td><td>{{ $lease->starts_on }} → {{ $lease->ends_on }}</td><td>{{ $lease->tenant_email ?: 'Chưa liên kết' }}</td><td><div class="table-actions"><a class="button-link" href="{{ route('rentals.record.show',['type'=>'tenant','record'=>$lease->id]) }}">Chi tiết</a><a class="button-link" href="{{ route('rentals.record.edit',['type'=>'tenant','record'=>$lease->id]) }}">Sửa</a></div></td></tr>
@foreach($leaseMembers->get($lease->id,collect()) as $member)
<tr><td><strong>{{ $member->full_name }}</strong><small>{{ $member->phone ?: 'Chưa có số điện thoại' }}</small></td><td>{{ $roomNames[$lease->room_id] }}</td><td>Ở ghép</td><td>{{ $member->joined_on }} → {{ $member->left_on ?: 'hiện tại' }}</td><td>{{ $member->email ?: 'Chưa liên kết' }}</td><td><div class="table-actions"><a class="button-link" href="{{ route('rentals.record.show',['type'=>'lease','record'=>$lease->id]) }}">Chi tiết</a><a class="button-link" href="{{ route('rentals.record.edit',['type'=>'lease','record'=>$lease->id]) }}">Sửa</a></div></td></tr>
@endforeach
@empty<tr><td colspan="6" class="empty">Chưa có người thuê.</td></tr>@endforelse
</tbody></table></div></section>
@endif

@if($section === 'invoices')
<section class="panel operation-panel"><header><h2>Phiếu thu và công nợ</h2><a class="button-link primary" href="{{ route('rentals.record.create','invoice') }}">+ Lập phiếu thu</a></header>
<div class="table-scroll"><table class="admin-table"><thead><tr><th>Kỳ · phòng</th><th>Tiền phòng</th><th>Điện</th><th>Nước</th><th>Dịch vụ</th><th>Tổng tiền</th><th>Hạn · trạng thái</th><th>Thao tác</th></tr></thead><tbody>
@forelse($invoices as $invoice)
<tr><td><strong>{{ substr($invoice->period,0,7) }}</strong><small>{{ $leaseNames[$invoice->lease_id] }}</small></td><td>{{ number_format($invoice->rent,0,',','.') }} ₫</td><td>{{ number_format($invoice->electricity) }} kWh · {{ number_format($invoice->electricity_cost,0,',','.') }} ₫</td><td>{{ number_format($invoice->water) }} m³ · {{ number_format($invoice->water_cost,0,',','.') }} ₫</td><td>{{ number_format($invoice->service_cost,0,',','.') }} ₫</td><td><strong>{{ number_format($invoice->total,0,',','.') }} ₫</strong></td><td>{{ $invoice->due_on }}<small>{{ $invoice->paid_at ? 'Đã thu' : ($invoice->due_on<$today ? 'Quá hạn' : 'Chưa thu') }}</small></td><td><div class="table-actions"><a class="button-link" href="{{ route('rentals.record.show',['type'=>'invoice','record'=>$invoice->id]) }}">Chi tiết</a>@if(!$invoice->paid_at)<a class="button-link" href="{{ route('rentals.record.edit',['type'=>'invoice','record'=>$invoice->id]) }}">Sửa</a><a class="button-link danger-link" href="{{ route('rentals.record.delete.confirm',['type'=>'invoice','record'=>$invoice->id]) }}">Xóa</a>@endif</div></td></tr>
@empty<tr><td colspan="8" class="empty">Chưa có phiếu thu.</td></tr>@endforelse
</tbody></table></div></section>
@endif

@if($section === 'maintenance')
<section class="panel operation-panel"><header><h2>Lịch bảo trì</h2><span>Chi phí tháng này: {{ number_format($maintenanceCost,0,',','.') }} ₫</span><a class="button-link primary" href="{{ route('rentals.record.create','maintenance') }}">+ Lập lịch</a></header>
<div class="table-scroll"><table class="admin-table"><thead><tr><th>Phòng</th><th>Công việc</th><th>Ngày dự kiến</th><th>Chi phí</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
@forelse($maintenance as $task)<tr><td>{{ $roomNames[$task->room_id] }}</td><td><strong>{{ $task->description }}</strong></td><td>{{ $task->scheduled_on }}</td><td>{{ $task->completed_at ? number_format($task->cost,0,',','.').' ₫' : '—' }}</td><td>{{ $task->completed_at ? 'Hoàn tất' : 'Đang chờ' }}</td><td><div class="table-actions"><a class="button-link" href="{{ route('rentals.record.show',['type'=>'maintenance','record'=>$task->id]) }}">Chi tiết</a>@if(!$task->completed_at)<a class="button-link" href="{{ route('rentals.record.edit',['type'=>'maintenance','record'=>$task->id]) }}">Sửa</a><a class="button-link danger-link" href="{{ route('rentals.record.delete.confirm',['type'=>'maintenance','record'=>$task->id]) }}">Xóa</a>@endif</div></td></tr>
@empty<tr><td colspan="6" class="empty">Chưa có lịch bảo trì.</td></tr>@endforelse
</tbody></table></div></section>
@endif

@if($section === 'requests')
<section class="panel operation-panel"><header><h2>Yêu cầu gia hạn / trả phòng</h2></header><div class="table-scroll"><table class="admin-table"><thead><tr><th>Yêu cầu</th><th>Người thuê · phòng</th><th>Ngày dự kiến</th><th>Ngày gửi</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
@forelse($leaseRequests as $item)<tr><td>{{ $item->request_type==='renew'?'Xin gia hạn':'Dự kiến trả phòng' }}</td><td><strong>{{ $item->tenant }}</strong><small>{{ $item->building }} · {{ $item->code }}</small></td><td>{{ $item->requested_date }}</td><td>{{ $item->created_at }}</td><td>{{ ['pending'=>'Chờ phản hồi','accepted'=>'Đã đồng ý','declined'=>'Đã từ chối'][$item->status]??$item->status }}</td><td><div class="table-actions"><a class="button-link" href="{{ route('rentals.record.show',['type'=>'request','record'=>$item->id]) }}">Chi tiết</a>@if($item->status==='pending')<a class="button-link" href="{{ route('rentals.record.edit',['type'=>'request','record'=>$item->id]) }}">Phản hồi</a>@endif</div></td></tr>
@empty<tr><td colspan="6" class="empty">Chưa có yêu cầu.</td></tr>@endforelse
</tbody></table></div></section>
@endif

@if($section === 'repairs')
<section class="panel operation-panel"><header><h2>Yêu cầu sửa chữa</h2></header><div class="table-scroll"><table class="admin-table"><thead><tr><th>Vấn đề</th><th>Phòng · hợp đồng</th><th>Người gửi</th><th>Ngày gửi</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
@forelse($repairs as $repair)<tr><td><strong>{{ $repair->title }}</strong></td><td>{{ $leaseNames[$repair->lease_id] }}</td><td>{{ $repair->tenant_name ?: 'Tài khoản đã xóa' }}</td><td>{{ $repair->created_at }}</td><td>{{ ['submitted'=>'Mới gửi','accepted'=>'Đã tiếp nhận','scheduled'=>'Thợ đang đến','completed'=>'Đã sửa xong'][$repair->status]??$repair->status }}</td><td><div class="table-actions"><a class="button-link" href="{{ route('rentals.record.show',['type'=>'repair','record'=>$repair->id]) }}">Chi tiết</a>@if($repair->status!=='completed')<a class="button-link" href="{{ route('rentals.record.edit',['type'=>'repair','record'=>$repair->id]) }}">Cập nhật</a>@endif</div></td></tr>
@empty<tr><td colspan="6" class="empty">Chưa có yêu cầu sửa chữa.</td></tr>@endforelse
</tbody></table></div><div class="pagination">{{ $repairs->links() }}</div></section>
@endif

@if($section === 'community')
<section class="panel operation-panel"><header><h2>Tin cộng đồng</h2></header><p class="table-help">Mở từng tin để xem nội dung và thực hiện duyệt.</p><div class="table-scroll"><table class="admin-table"><thead><tr><th>Loại tin · tiêu đề</th><th>Khu · phòng</th><th>Người đăng</th><th>Ngày đăng</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
@forelse($communityPosts as $post)<tr><td><strong>{{ $post->title }}</strong><small>{{ ['group_buy'=>'Gom đơn','market'=>'Pass đồ','roommate'=>'Ở ghép','sublease'=>'Sang nhượng'][$post->kind]??$post->kind }}</small></td><td>{{ $post->building }} · {{ $post->room_code }}</td><td>{{ $post->author_name }}</td><td>{{ $post->created_at }}</td><td>{{ ['pending'=>'Chờ duyệt','active'=>'Đang hiển thị','rejected'=>'Đã từ chối','closed'=>'Đã đóng'][$post->status]??$post->status }}</td><td><div class="table-actions"><a class="button-link" href="{{ route('rentals.record.show',['type'=>'community','record'=>$post->id]) }}">Chi tiết</a>@if($post->status==='pending')<a class="button-link" href="{{ route('rentals.record.edit',['type'=>'community','record'=>$post->id]) }}">Duyệt / sửa</a>@endif</div></td></tr>
@empty<tr><td colspan="6" class="empty">Chưa có tin cộng đồng.</td></tr>@endforelse
</tbody></table></div></section>
@endif
@endsection
