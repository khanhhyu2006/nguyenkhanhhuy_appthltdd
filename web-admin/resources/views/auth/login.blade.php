@extends('layouts.admin')
@section('title', 'Đăng nhập quản trị')

@section('body')
<main class="login">
    <section class="login-form">
        <div class="brand">Quản lý phòng trọ</div>
        <h1>Đăng nhập quản trị</h1>
        <p class="muted">Dùng tài khoản quản trị để truy cập hệ thống.</p>

        @include('admin.errors')
        <form method="post" action="{{ route('login') }}" class="fields">
            @csrf
            <label>Email quản trị <input name="email" type="email" value="{{ old('email') }}" autocomplete="username" required maxlength="191"></label>
            <label>Mật khẩu <input name="password" type="password" autocomplete="current-password" required maxlength="255"></label>
            <button class="primary">Đăng nhập</button>
        </form>

    </section>
    <aside class="login-art"><div><strong>Quản lý phòng trọ</strong><p>Theo dõi phòng, hợp đồng, tiền điện nước và công nợ.</p></div></aside>
</main>
@endsection
