@extends('layouts.admin')

@section('body')
<div class="shell admin-shell">
    <aside class="sidebar">
        {{-- Mở trang Tổng quan. --}}
        <a class="brand" href="{{ route('overview') }}"><x-site-brand :branding="$branding" /></a>
        <nav aria-label="Quản trị">
            {{-- Mở trang Tổng quan. --}}
            <a href="{{ route('overview') }}" @if(request()->routeIs('overview')) aria-current="page" @endif>Tổng quan</a>
            {{-- Mở Cấu hình & tác vụ. --}}
            @if (auth()->user()->isSuperAdmin())<a href="{{ route('settings') }}">Cấu hình & tác vụ</a>
            {{-- Mở trang Vận hành. --}}
            <a href="{{ route('operations') }}" @if(request()->routeIs('operations*')) aria-current="page" @endif>Vận hành</a>@endif
            @foreach (config('admin-navigation') as $group => $sections)
                <div class="nav-group" data-area="{{ $sections[0] }}">
                    <p>{{ $group }}</p>
                    @include('admin.data-links', ['sections' => $sections, 'tableCounts' => null])
                </div>
            @endforeach
        </nav>
        {{-- Gửi POST đến LoginController::logout() để kết thúc phiên. --}}
        <form method="post" action="{{ route('logout') }}">@csrf<button type="submit">Đăng xuất</button></form>
    </aside>
    <div class="workspace">
        <header class="topbar"><span>Quản trị nội dung</span><strong>{{ auth()->user()->full_name }}</strong></header>
        <main>
            <h1>@yield('title')</h1>
            @if (session('status')) <p class="status" role="status">{{ session('status') }}</p> @endif
            @include('admin.errors')
            @yield('content')
        </main>
    </div>
</div>
@endsection
