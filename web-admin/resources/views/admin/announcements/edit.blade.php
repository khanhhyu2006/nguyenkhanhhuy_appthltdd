{{-- Trang chỉnh sửa và ghim thông báo chung. --}}
@extends('admin.shell')
@section('title', 'Cập nhật thông báo')
@section('content')
<p class="back-link"><a href="{{ route('rentals.announcements.index') }}">← Quay lại danh sách thông báo</a></p>

<section class="panel operation-panel record-page">
    <header>
        <div>
            <span class="eyebrow">THÔNG BÁO #{{ $record->id }}</span>
            <h2>Chỉnh sửa thông báo cư dân</h2>
        </div>
        <div class="table-actions">
            <form method="post" action="{{ route('rentals.announcements.pin', $record->id) }}">
                @csrf
                <button type="submit">{{ $record->is_pinned ? 'Bỏ ghim thông báo' : 'Ghim lên đầu' }}</button>
            </form>
            <a class="button-link danger-link" href="{{ route('rentals.announcements.delete.confirm', $record->id) }}">Xóa</a>
        </div>
    </header>
    <form class="record-form" method="post" action="{{ route('rentals.announcements.update', $record->id) }}">
        @csrf
        @method('PUT')
        <div class="fields editor" style="padding:0;">
            <label>
                Phạm vi gửi
                <select name="building">
                    <option value="">Tất cả các dãy trọ</option>
                    @foreach($buildings as $buildingName)
                        <option value="{{ $buildingName }}" @selected(old('building', $record->building) === $buildingName)>{{ $buildingName }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                Mức độ ưu tiên
                <select name="priority" required>
                    <option value="normal" @selected(old('priority', $record->priority) === 'normal')>Thông thường</option>
                    <option value="important" @selected(old('priority', $record->priority) === 'important')>Quan trọng</option>
                    <option value="urgent" @selected(old('priority', $record->priority) === 'urgent')>Khẩn cấp</option>
                </select>
            </label>
            <label class="wide">
                Tiêu đề thông báo
                <input name="title" maxlength="160" value="{{ old('title', $record->title) }}" required>
            </label>
            <label class="wide">
                Nội dung chi tiết
                <textarea name="body" rows="4" maxlength="3000" required>{{ old('body', $record->body) }}</textarea>
            </label>
            <label class="wide" style="display:flex;align-items:center;gap:10px;">
                <input type="checkbox" name="is_pinned" value="1" style="width:18px;height:18px;" @checked(old('is_pinned', $record->is_pinned))>
                Ghim thông báo này lên đầu mục Thông báo trên app
            </label>
        </div>
        <div class="row-actions">
            <button class="primary" type="submit">Lưu thay đổi</button>
            <a class="button-link" href="{{ route('rentals.announcements.index') }}">Hủy</a>
        </div>
    </form>
</section>
@endsection
