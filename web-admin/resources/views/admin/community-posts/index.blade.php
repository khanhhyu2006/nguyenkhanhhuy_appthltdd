{{-- Màn hình quản trị mục: community. --}}
@extends('admin.shell')
@section('title', $titles['community'])
@section('content')
@include('admin.partials.subtabs', ['group' => 'community'])
<section class="panel operation-panel"><header><h2>Tin cộng đồng</h2></header><p class="table-help">Danh sách lấy từ bài đăng và lượt quan tâm đã lưu trong MySQL.</p><div class="table-scroll"><table class="admin-table"><thead><tr><th>Loại tin · tiêu đề</th><th>Khu · phòng</th><th>Người đăng</th><th>Người quan tâm</th><th>Ngày đăng</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
@forelse($communityPosts as $post)<tr><td><strong>{{ $post->title }}</strong><small>{{ ['group_buy'=>'Gom đơn','market'=>'Thanh lý đồ','roommate'=>'Ở ghép','sublease'=>'Sang nhượng'][$post->kind]??$post->kind }}</small></td><td>{{ $post->building }} · {{ $post->room_code }}</td><td>{{ $post->author_name }}</td><td>{{ $post->participants_count }}</td><td>{{ $post->created_at }}</td><td>{{ ['pending'=>'Chờ duyệt','active'=>'Đang hiển thị','rejected'=>'Đã từ chối','closed'=>'Đã đóng'][$post->status]??$post->status }}</td><td><div class="table-actions"><a class="button-link" href="{{ route('rentals.record.show',['type'=>'community','record'=>$post->id]) }}">Chi tiết</a>@if($post->status==='pending')<a class="button-link" href="{{ route('rentals.record.edit',['type'=>'community','record'=>$post->id]) }}">Duyệt</a>@endif</div></td></tr>
@empty<tr><td colspan="7" class="empty">Chưa có tin cộng đồng.</td></tr>@endforelse
</tbody></table></div><div class="pagination">{{ $communityPosts->links() }}</div></section>
@endsection
