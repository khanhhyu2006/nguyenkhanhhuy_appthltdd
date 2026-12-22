{{-- Trang xác nhận xóa hồ sơ CCCD & tạm trú. --}}
@extends('admin.shell')
@section('title', 'Xác nhận xóa hồ sơ CCCD')
@section('content')
<p class="back-link"><a href="{{ route('rentals.residents.index') }}">← Quay lại danh sách CCCD & Tạm trú</a></p>

<section class="panel operation-panel record-page">
    <header><h2>Xác nhận xóa hồ sơ CCCD</h2></header>
    <div class="record-form">
        <p>Hồ sơ #{{ $record->id }}: <strong>{{ $record->full_name }}</strong> · CCCD {{ $record->cccd_number }} ({{ $record->lease->room->building }} · {{ $record->lease->room->code }})</p>
        <p>Thao tác này sẽ xóa hồ sơ CCCD và thông tin tạm trú khỏi hệ thống. Hãy xác nhận nếu bạn chắc chắn.</p>
        <form method="post" action="{{ route('rentals.residents.destroy', $record->id) }}" class="row-actions">
            @csrf
            @method('DELETE')
            <button class="danger" type="submit">Xác nhận xóa</button>
            <a class="button-link" href="{{ route('rentals.residents.index') }}">Hủy</a>
        </form>
    </div>
</section>
@endsection
