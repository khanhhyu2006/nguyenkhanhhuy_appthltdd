@extends('admin.shell')
@section('title', 'Nhận diện thương hiệu')
@section('content')
<div class="overview-grid">
    <section class="panel">
        {{-- Mở Cấu hình & tác vụ. --}}
        <header><h2>Thông tin website</h2><a href="{{ route('settings') }}">Về cấu hình</a></header>
        {{-- Gửi PATCH đến BrandSettingsController::update() để lưu thương hiệu. --}}
        <form class="fields editor" method="post" action="{{ route('settings.branding.update') }}" enctype="multipart/form-data">
            @csrf @method('PATCH')
            <label>Tên thương hiệu <input name="name" required maxlength="80" value="{{ old('name', $branding->name) }}"></label>
            <label>Màu nhận diện <input type="color" name="accent" required value="{{ old('accent', $branding->accent) }}"></label>
            <label class="wide">Dòng giới thiệu <input name="tagline" maxlength="150" value="{{ old('tagline', $branding->tagline) }}"></label>
            <label class="wide">Email hỗ trợ <input name="support_email" type="email" maxlength="191" value="{{ old('support_email', $branding->support_email) }}"></label>
            <label class="wide">Logo <input name="logo" type="file" accept="image/png,image/jpeg,image/webp"><small>PNG, JPG hoặc WebP, tối đa 2 MB.</small></label>
            @if ($branding->logo_path)
                <label class="check-label wide"><input name="remove_logo" type="checkbox" value="1" @checked(old('remove_logo'))> Bỏ logo hiện tại</label>
            @endif
            <div class="wide"><button class="primary">Lưu thương hiệu</button></div>
        </form>
    </section>
    <section class="panel">
        <header><h2>Nhận diện đang dùng</h2></header>
        <div class="inset-note fields">
            <div class="brand"><x-site-brand :branding="$branding" /></div>
            @if ($branding->tagline)<p>{{ $branding->tagline }}</p>@endif
            @if ($branding->support_email)<p>Hỗ trợ · <a href="mailto:{{ $branding->support_email }}">{{ $branding->support_email }}</a></p>@endif
        </div>
    </section>
</div>
@endsection
