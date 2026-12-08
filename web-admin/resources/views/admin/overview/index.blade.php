{{-- Màn hình quản trị mục: overview. --}}
@extends('admin.shell')
@section('title', $titles['overview'])
@section('content')
<div class="metrics">
    <div class="panel metric"><strong>{{ $occupied->count() }}/{{ $rooms->count() }}</strong>Phòng đang ở</div>
    <div class="panel metric"><strong>{{ $invoices->whereNull('paid_at')->count() }}</strong>Phiếu chưa thu</div>
    <div class="panel metric"><strong>{{ number_format($collected, 0, ',', '.') }} ₫</strong>Đã thu tháng này</div>
    <div class="panel metric"><strong>{{ number_format($collected - $maintenanceCost, 0, ',', '.') }} ₫</strong>Thực thu sau chi bảo trì tháng này</div>
</div>
<section class="panel operation-panel"><header><h2>Các khu vực quản lý</h2></header><div class="admin-shortcuts">
    @foreach([['rooms','Phòng trọ','Danh sách phòng và thông tin an toàn'],['tenants','Người thuê','Tài khoản được liên kết'],['leases','Hợp đồng','Thời hạn thuê và tiền cọc'],['invoices','Hóa đơn & công nợ','Phiếu thu theo từng kỳ'],['maintenance','Bảo trì','Lịch và chi phí bảo trì'],['repairs','Sửa chữa','Theo dõi yêu cầu sửa chữa'],['requests','Yêu cầu gia hạn','Phản hồi đề nghị người thuê'],['community','Cộng đồng','Tin đăng và người quan tâm'],['parcels','Nhờ nhận hàng','Lời nhờ, người nhận và trạng thái']] as [$key,$label,$description])
        <a href="{{ route('rentals.section', ['section' => $key]) }}"><strong>{{ $label }}</strong><span>{{ $description }}</span></a>
    @endforeach
</div></section>
@endsection
