{{-- Trang cập nhật tài sản bàn giao của phòng trọ. --}}
@extends('admin.shell')
@section('title', 'Cập nhật tài sản phòng')
@section('content')
<p class="back-link"><a href="{{ route('rentals.record.show', ['type' => 'room', 'record' => $roomModel->id]) }}">← Quay lại chi tiết phòng {{ $roomModel->building }} · {{ $roomModel->code }}</a></p>

<section class="panel operation-panel record-page">
    <header>
        <div>
            <span class="eyebrow">TÀI SẢN PHÒNG #{{ $record->id }}</span>
            <h2>{{ $record->name }} · {{ $roomModel->building }} · {{ $roomModel->code }}</h2>
        </div>
        <a class="button-link danger-link" href="{{ route('rentals.room.assets.delete.confirm', ['room' => $roomModel->id, 'asset' => $record->id]) }}">Xóa tài sản</a>
    </header>
    <form class="record-form" method="post" action="{{ route('rentals.room.assets.update', ['room' => $roomModel->id, 'asset' => $record->id]) }}">
        @csrf
        @method('PUT')
        <div class="fields editor" style="padding:0;">
            <label>
                Tình trạng hiện tại
                <select name="condition" required>
                    <option value="new" @selected(old('condition', $record->condition) === 'new')>Mới 100%</option>
                    <option value="good" @selected(old('condition', $record->condition) === 'good')>Tốt</option>
                    <option value="fair" @selected(old('condition', $record->condition) === 'fair')>Trầy xước nhẹ</option>
                    <option value="damaged" @selected(old('condition', $record->condition) === 'damaged')>Hư hỏng</option>
                </select>
            </label>
            <label>
                Số lượng
                <input type="number" name="quantity" min="1" max="100" value="{{ old('quantity', $record->quantity) }}" required>
            </label>
            <label>
                Giá trị ước tính (₫)
                <input type="number" name="estimated_value" min="0" max="500000000" value="{{ old('estimated_value', $record->estimated_value) }}">
            </label>
            <label class="wide">
                Ghi chú tình trạng
                <input name="note" maxlength="300" value="{{ old('note', $record->note) }}">
            </label>
        </div>
        <div class="row-actions">
            <button class="primary" type="submit">Lưu thay đổi</button>
            <a class="button-link" href="{{ route('rentals.record.show', ['type' => 'room', 'record' => $roomModel->id]) }}">Hủy</a>
        </div>
    </form>
</section>
@endsection
