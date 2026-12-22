{{-- Trang xác nhận chạy quét tự động cấn trừ tiền cọc quá hạn (tách riêng khỏi trang danh sách hợp đồng). --}}
@extends('admin.shell')
@section('title', 'Quét trừ cọc quá hạn')
@section('content')
<p class="back-link"><a href="{{ route('rentals.section', ['section' => 'leases']) }}">← Quay lại danh sách hợp đồng</a></p>

<section class="panel operation-panel record-page">
    <header>
        <div>
            <span class="eyebrow">TỰ ĐỘNG HÓA SỔ CÁI TIỀN CỌC</span>
            <h2>Quét & cấn trừ tiền cọc cho các phiếu thu quá hạn</h2>
        </div>
    </header>
    <div class="record-form">
        <p>Hệ thống sẽ kiểm tra tất cả hợp đồng đang bật chế độ <strong>tự động trừ dần tiền cọc khi quá hạn</strong> (hiện có <strong>{{ $leases->count() }}</strong> hợp đồng đủ điều kiện còn số dư cọc) và tạo bút toán cấn trừ kèm thông báo gửi tới ứng dụng người thuê.</p>

        @if($leases->isNotEmpty())
            <div class="table-scroll">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Phòng · Khách thuê</th>
                            <th>Số dư cọc</th>
                            <th>Ngưỡng trễ hạn áp dụng</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($leases as $lease)
                            <tr>
                                <td><strong>{{ $lease->room->building }} · {{ $lease->room->code }}</strong><small>{{ $lease->tenant }}</small></td>
                                <td>{{ number_format((int) $lease->deposit_balance, 0, ',', '.') }} ₫</td>
                                <td>Sau {{ (int) ($lease->overdue_offset_days ?? 10) }} ngày quá hạn</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <form method="post" action="{{ route('rentals.deposit.run-overdue') }}" class="row-actions">
            @csrf
            <button type="submit" class="primary">Chạy quét tự động trừ cọc ngay</button>
            <a class="button-link" href="{{ route('rentals.section', ['section' => 'leases']) }}">Hủy</a>
        </form>
    </div>
</section>
@endsection
