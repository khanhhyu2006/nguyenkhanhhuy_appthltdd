@extends('layouts.admin')
@section('title', $customer ? 'Đăng nhập' : 'Đăng nhập quản trị')

@section('body')
<main class="login">
    <section class="login-form">
        <div class="brand"><x-site-brand :branding="$branding" /></div>
        <h1>{{ $customer ? 'Đăng nhập BillTrack' : 'Đăng nhập quản trị' }}</h1>
        <p class="muted">{{ $customer ? 'Xem thông báo gia hạn và đặt mốc nhắc của bạn.' : 'Dùng tài khoản quản trị để truy cập hệ thống.' }}</p>
        @if ($branding->tagline)<p class="muted">{{ $branding->tagline }}</p>@endif
        @include('admin.errors')
        {{-- Chuyển giữa form đăng nhập khách và quản trị hoặc gửi form đến route tương ứng. --}}
        <form method="post" action="{{ route($customer ? 'customer.login' : 'login') }}" class="fields">
            @csrf
            <label>{{ $customer ? 'Email' : 'Email quản trị' }} <input name="email" type="email" value="{{ old('email') }}" autocomplete="username" required maxlength="191"></label>
            <label>Mật khẩu <input name="password" type="password" autocomplete="current-password" required maxlength="255"></label>
            <button class="primary">Đăng nhập</button>
        </form>
        {{-- Chuyển giữa form đăng nhập khách và quản trị hoặc gửi form đến route tương ứng. --}}
        <p class="inset-note"><a href="{{ route($customer ? 'login' : 'customer.login') }}">{{ $customer ? 'Đăng nhập quản trị' : 'Cổng khách hàng' }}</a></p>
    </section>
    <aside class="login-art"><div><strong>Quản lý gói định kỳ</strong><p>Theo dõi dịch vụ, lịch gia hạn và tỷ giá từ một trang quản trị.</p></div></aside>
</main>
@endsection
