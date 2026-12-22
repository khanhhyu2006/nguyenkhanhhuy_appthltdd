{{-- Trang lọc và xuất báo cáo Excel (CSV) riêng khỏi trang Tổng quan. --}}
@extends('admin.shell')
@section('title', 'Xuất báo cáo tài chính')
@section('content')
@include('admin.partials.subtabs', ['group' => 'finance'])
<p class="back-link"><a href="{{ route('rentals.index') }}">← Quay lại Tổng quan</a></p>

<section class="panel operation-panel record-page">
    <header>
        <div>
            <span class="eyebrow">BÁO CÁO KẾ TOÁN</span>
            <h2>Xuất báo cáo hóa đơn & công nợ (CSV / Excel)</h2>
        </div>
    </header>
    <form class="record-form" method="get" action="{{ route('rentals.reports.invoices-csv') }}">
        <p class="muted">Chọn kỳ tháng hoặc dãy trọ cần đối soát. Để trống để xuất toàn bộ phiếu thu từ trước đến nay (định dạng UTF-8 mở trực tiếp bằng Excel).</p>
        <div class="fields editor" style="padding:0;">
            <label>
                Kỳ hóa đơn (không bắt buộc)
                <input type="month" name="period">
            </label>
            <label>
                Dãy trọ (không bắt buộc)
                <select name="building">
                    <option value="">Tất cả dãy trọ</option>
                    @foreach($buildings as $buildingName)
                        <option value="{{ $buildingName }}">{{ $buildingName }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <div class="row-actions">
            <button type="submit" class="primary">Tải file CSV báo cáo</button>
            <a class="button-link" href="{{ route('rentals.index') }}">Hủy</a>
        </div>
    </form>
</section>
@endsection
