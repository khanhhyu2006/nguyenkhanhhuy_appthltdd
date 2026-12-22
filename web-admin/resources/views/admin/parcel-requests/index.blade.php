{{-- Màn hình quản trị mục: parcels. --}}
@extends('admin.shell')
@section('title', $titles['parcels'])
@section('content')
@include('admin.partials.subtabs', ['group' => 'community'])
<section class="panel operation-panel"><header><h2>Yêu cầu nhờ nhận hàng</h2></header><p class="table-help">Theo dõi dữ liệu lời nhờ, người gửi, người nhận giúp và trạng thái từ ứng dụng người thuê.</p><div class="table-scroll"><table class="admin-table"><thead><tr><th>Khu · phòng</th><th>Người gửi</th><th>Nội dung</th><th>Người nhận giúp</th><th>Thời điểm</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
@forelse($parcelRequests as $parcel)<tr><td>{{ $parcel->building }} · {{ $parcel->room_code }}</td><td>{{ $parcel->author_name }}</td><td>{{ $parcel->description }}</td><td>{{ $parcel->helper_name ?: 'Chưa có' }}</td><td>{{ $parcel->created_at }}</td><td>{{ ['open'=>'Đang chờ','claimed'=>'Đã có người nhận','completed'=>'Hoàn tất','cancelled'=>'Đã hủy'][$parcel->status]??$parcel->status }}</td><td><a class="button-link" href="{{ route('rentals.record.show',['type'=>'parcel','record'=>$parcel->id]) }}">Chi tiết</a></td></tr>
@empty<tr><td colspan="7" class="empty">Chưa có yêu cầu nhận hàng trong dữ liệu MySQL.</td></tr>@endforelse
</tbody></table></div><div class="pagination">{{ $parcelRequests->links() }}</div></section>
@endsection
