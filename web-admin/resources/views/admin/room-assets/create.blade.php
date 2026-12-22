{{-- Trang thêm tài sản bàn giao riêng cho phòng trọ. --}}
@extends('admin.shell')
@section('title', 'Thêm tài sản phòng')
@section('content')
<p class="back-link"><a href="{{ route('rentals.record.show', ['type' => 'room', 'record' => $roomModel->id]) }}">← Quay lại chi tiết phòng {{ $roomModel->building }} · {{ $roomModel->code }}</a></p>

<section class="panel operation-panel record-page">
    <header>
        <div>
            <span class="eyebrow">BÀN GIAO NỘI THẤT</span>
            <h2>Thêm tài sản cho {{ $roomModel->building }} · {{ $roomModel->code }}</h2>
        </div>
    </header>
    <form class="record-form" method="post" action="{{ route('rentals.room.assets.store', $roomModel->id) }}">
        @csrf
        <div class="fields editor" style="padding:0;">
            <label>
                Tên tài sản / thiết bị
                <input name="name" maxlength="120" value="{{ old('name') }}" placeholder="Ví dụ: Máy lạnh Inverter, Tủ lạnh, Chìa khóa..." required>
            </label>
            <label>
                Số lượng
                <input type="number" name="quantity" min="1" max="100" value="{{ old('quantity', 1) }}" required>
            </label>
            <label>
                Tình trạng lúc bàn giao
                <select name="condition" required>
                    <option value="new" @selected(old('condition') === 'new')>Mới 100%</option>
                    <option value="good" @selected(old('condition', 'good') === 'good')>Tốt</option>
                    <option value="fair" @selected(old('condition') === 'fair')>Trầy xước nhẹ</option>
                    <option value="damaged" @selected(old('condition') === 'damaged')>Hư hỏng</option>
                </select>
            </label>
            <label>
                Giá trị ước tính (₫)
                <input type="number" name="estimated_value" min="0" max="500000000" value="{{ old('estimated_value', 0) }}" required>
            </label>
            <label class="wide">
                Ghi chú tình trạng
                <input name="note" maxlength="300" value="{{ old('note') }}" placeholder="Ví dụ: Điều khiển nguyên vẹn, đã vệ sinh định kỳ">
            </label>
        </div>
        <div class="row-actions">
            <button class="primary" type="submit">Lưu tài sản</button>
            <a class="button-link" href="{{ route('rentals.record.show', ['type' => 'room', 'record' => $roomModel->id]) }}">Hủy</a>
        </div>
    </form>
</section>
@endsection
