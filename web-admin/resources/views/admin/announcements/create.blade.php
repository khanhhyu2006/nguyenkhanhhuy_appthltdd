{{-- Trang đăng thông báo chung mới cho dãy trọ. --}}
@extends('admin.shell')
@section('title', 'Đăng thông báo dãy trọ')
@section('content')
<p class="back-link"><a href="{{ route('rentals.announcements.index') }}">← Quay lại danh sách thông báo</a></p>

<section class="panel operation-panel record-page">
    <header>
        <div>
            <span class="eyebrow">PHÁT HÀNH THÔNG BÁO MỚI</span>
            <h2>Gửi thông báo tới cư dân trên app</h2>
        </div>
    </header>
    <form class="record-form" method="post" action="{{ route('rentals.announcements.store') }}">
        @csrf
        <div class="fields editor" style="padding:0;">
            <label>
                Phạm vi gửi
                <select name="building">
                    <option value="">Tất cả các dãy trọ</option>
                    @foreach($buildings as $buildingName)
                        <option value="{{ $buildingName }}" @selected(old('building') === $buildingName)>{{ $buildingName }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                Mức độ ưu tiên
                <select name="priority" required>
                    <option value="normal" @selected(old('priority') === 'normal')>Thông thường</option>
                    <option value="important" @selected(old('priority') === 'important')>Quan trọng</option>
                    <option value="urgent" @selected(old('priority') === 'urgent')>Khẩn cấp (cắt điện/nước, PCCC...)</option>
                </select>
            </label>
            <label class="wide">
                Tiêu đề thông báo
                <input name="title" maxlength="160" value="{{ old('title') }}" placeholder="Ví dụ: Lịch bảo trì hệ thống điện nước sáng Chủ nhật" required>
            </label>
            <label class="wide">
                Nội dung chi tiết
                <textarea name="body" rows="4" maxlength="3000" placeholder="Ghi rõ thời gian, phạm vi ảnh hưởng và lưu ý cho cư dân..." required>{{ old('body') }}</textarea>
            </label>
            <label class="wide" style="display:flex;align-items:center;gap:10px;">
                <input type="checkbox" name="is_pinned" value="1" style="width:18px;height:18px;" @checked(old('is_pinned'))>
                Ghim thông báo này lên đầu mục Thông báo trên app
            </label>
        </div>
        <div class="row-actions">
            <button class="primary" type="submit">Đăng thông báo ngay</button>
            <a class="button-link" href="{{ route('rentals.announcements.index') }}">Hủy</a>
        </div>
    </form>
</section>
@endsection
