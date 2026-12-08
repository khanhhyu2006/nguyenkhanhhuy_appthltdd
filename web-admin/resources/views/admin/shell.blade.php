@extends('layouts.admin')

@section('body')
<div class="shell admin-shell">
    <aside class="sidebar">
        <a class="brand" href="{{ route('rentals.index') }}"><span class="logo" aria-hidden="true">NT</span><span>Nhà trọ</span></a>
        <nav aria-label="Quản trị">
            <div class="nav-group"><p>VẬN HÀNH</p>
                @php
                    $adminLinks = [
                    ['overview', 'Tổng quan', 'rentals.index'], ['rooms', 'Phòng trọ', 'rentals.section'],
                    ['tenants', 'Người thuê', 'rentals.section'], ['leases', 'Hợp đồng', 'rentals.section'],
                    ['invoices', 'Hóa đơn & công nợ', 'rentals.section'], ['maintenance', 'Bảo trì', 'rentals.section'],
                    ['repairs', 'Báo hỏng / sửa chữa', 'rentals.section'], ['requests', 'Yêu cầu gia hạn', 'rentals.section'],
                    ['community', 'Cộng đồng cư dân', 'rentals.section'], ['parcels', 'Nhờ nhận hàng', 'rentals.section'],
                    ];
                    $activeSection = request()->route('section') ?? 'overview';
                @endphp
                @foreach($adminLinks as [$key, $label, $routeName])
                    @php($link = $routeName === 'rentals.index' ? route($routeName) : route($routeName, ['section' => $key]))
                <a href="{{ $link }}" @if($activeSection === $key) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </div>
        </nav>
        {{-- Gửi POST đến LoginController::logout() để kết thúc phiên. --}}
        <form method="post" action="{{ route('logout') }}">@csrf<button type="submit">Đăng xuất</button></form>
    </aside>
    <div class="workspace">
        <header class="topbar"><span>Vận hành nhà cho thuê</span><strong>{{ auth()->user()->full_name }}</strong></header>
        <main>
            <h1>@yield('title')</h1>
            @if (session('status')) <p class="status" role="status">{{ session('status') }}</p> @endif
            @include('admin.errors')
            @yield('content')
        </main>
    </div>
</div>
@endsection
