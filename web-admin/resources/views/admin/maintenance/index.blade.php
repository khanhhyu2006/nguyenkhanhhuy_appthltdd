{{-- Màn hình quản trị mục: maintenance. --}}
@extends('admin.shell')
@section('title', $titles['maintenance'])
@section('content')
@include('admin.partials.subtabs', ['group' => 'maintenance'])
<section class="panel operation-panel"><header><h2>Lịch bảo trì</h2><span>Chi phí tháng này: {{ number_format($maintenanceCost,0,',','.') }} ₫</span><a class="button-link primary" href="{{ route('rentals.record.create','maintenance') }}">+ Lập lịch</a></header>
<div class="table-scroll"><table class="admin-table"><thead><tr><th>Phòng</th><th>Công việc</th><th>Ngày dự kiến</th><th>Chi phí</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
@forelse($maintenance as $task)<tr><td>{{ $roomNames[$task->room_id] }}</td><td><strong>{{ $task->description }}</strong></td><td>{{ $task->scheduled_on }}</td><td>{{ $task->completed_at ? number_format($task->cost,0,',','.').' ₫' : '—' }}</td><td>{{ $task->completed_at ? 'Hoàn tất' : 'Đang chờ' }}</td><td><div class="table-actions"><a class="button-link" href="{{ route('rentals.record.show',['type'=>'maintenance','record'=>$task->id]) }}">Chi tiết</a>@if(!$task->completed_at)<a class="button-link" href="{{ route('rentals.record.edit',['type'=>'maintenance','record'=>$task->id]) }}">Sửa</a><a class="button-link danger-link" href="{{ route('rentals.record.delete.confirm',['type'=>'maintenance','record'=>$task->id]) }}">Xóa</a>@endif</div></td></tr>
@empty<tr><td colspan="6" class="empty">Chưa có lịch bảo trì.</td></tr>@endforelse
</tbody></table></div></section>
@endsection
