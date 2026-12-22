{{-- Trang xác nhận xóa tài sản bàn giao khỏi phòng trọ. --}}
@extends('admin.shell')
@section('title', 'Xác nhận xóa tài sản phòng')
@section('content')
<p class="back-link"><a href="{{ route('rentals.record.show', ['type' => 'room', 'record' => $roomModel->id]) }}">← Quay lại chi tiết phòng {{ $roomModel->building }} · {{ $roomModel->code }}</a></p>

<section class="panel operation-panel record-page">
    <header><h2>Xác nhận xóa tài sản bàn giao</h2></header>
    <div class="record-form">
        <p>Tài sản #{{ $record->id }}: <strong>{{ $record->name }}</strong> (SL: {{ $record->quantity }}) tại {{ $roomModel->building }} · {{ $roomModel->code }}</p>
        <p>Thao tác này sẽ xóa tài sản khỏi danh mục kiểm kê của phòng. Hãy xác nhận nếu bạn chắc chắn.</p>
        <form method="post" action="{{ route('rentals.room.assets.destroy', ['room' => $roomModel->id, 'asset' => $record->id]) }}" class="row-actions">
            @csrf
            @method('DELETE')
            <button class="danger" type="submit">Xác nhận xóa</button>
            <a class="button-link" href="{{ route('rentals.record.show', ['type' => 'room', 'record' => $roomModel->id]) }}">Hủy</a>
        </form>
    </div>
</section>
@endsection
