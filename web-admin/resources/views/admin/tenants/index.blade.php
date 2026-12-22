{{-- Màn hình quản trị mục: tenants. --}}
@extends('admin.shell')
@section('title', $titles['tenants'])
@section('content')
@include('admin.partials.subtabs', ['group' => 'leases'])
<section class="panel operation-panel"><header><h2>Danh sách người thuê</h2><span>Chọn một người để xem hợp đồng và cập nhật tài khoản ứng dụng.</span></header>
<div class="table-scroll"><table class="admin-table"><thead><tr><th>Người thuê</th><th>Phòng</th><th>Vai trò</th><th>Thời gian</th><th>Gmail ứng dụng</th><th>Thao tác</th></tr></thead><tbody>
@forelse($leases as $lease)
<tr><td><strong>{{ $lease->tenant }}</strong></td><td>{{ $roomNames[$lease->room_id] }}</td><td>Người thuê chính</td><td>{{ $lease->starts_on }} → {{ $lease->ends_on }}</td><td>{{ $lease->tenant_email ?: 'Chưa liên kết' }}</td><td><div class="table-actions"><a class="button-link" href="{{ route('rentals.record.show',['type'=>'tenant','record'=>$lease->id]) }}">Chi tiết</a><a class="button-link" href="{{ route('rentals.record.edit',['type'=>'tenant','record'=>$lease->id]) }}">Sửa</a></div></td></tr>
@foreach($leaseMembers->get($lease->id,collect()) as $member)
<tr><td><strong>{{ $member->full_name }}</strong><small>{{ $member->phone ?: 'Chưa có số điện thoại' }}</small></td><td>{{ $roomNames[$lease->room_id] }}</td><td>Ở ghép</td><td>{{ $member->joined_on }} → {{ $member->left_on ?: 'hiện tại' }}</td><td>{{ $member->email ?: 'Chưa liên kết' }}</td><td><div class="table-actions"><a class="button-link" href="{{ route('rentals.record.show',['type'=>'lease','record'=>$lease->id]) }}">Chi tiết</a><a class="button-link" href="{{ route('rentals.record.edit',['type'=>'lease','record'=>$lease->id]) }}">Sửa</a></div></td></tr>
@endforeach
@empty<tr><td colspan="6" class="empty">Chưa có người thuê.</td></tr>@endforelse
</tbody></table></div></section>
@endsection
