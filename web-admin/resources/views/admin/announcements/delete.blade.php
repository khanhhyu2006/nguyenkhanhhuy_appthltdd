{{-- Trang xác nhận xóa thông báo dãy trọ. --}}
@extends('admin.shell')
@section('title', 'Xác nhận xóa thông báo')
@section('content')
<p class="back-link"><a href="{{ route('rentals.announcements.index') }}">← Quay lại danh sách thông báo</a></p>

<section class="panel operation-panel record-page">
    <header><h2>Xác nhận xóa thông báo</h2></header>
    <div class="record-form">
        <p>Thông báo #{{ $record->id }}: <strong>{{ $record->title }}</strong> ({{ $record->building ?: 'Toàn khu trọ' }})</p>
        <p>Thông báo sẽ bị gỡ khỏi danh sách hiển thị trên app của người thuê. Hãy xác nhận nếu bạn chắc chắn.</p>
        <form method="post" action="{{ route('rentals.announcements.destroy', $record->id) }}" class="row-actions">
            @csrf
            @method('DELETE')
            <button class="danger" type="submit">Xác nhận xóa</button>
            <a class="button-link" href="{{ route('rentals.announcements.index') }}">Hủy</a>
        </form>
    </div>
</section>
@endsection
