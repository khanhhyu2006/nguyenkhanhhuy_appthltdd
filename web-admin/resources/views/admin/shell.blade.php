@extends('layouts.admin')

@section('body')
<div class="shell admin-shell">
    <aside class="sidebar">
        <a class="brand" href="{{ route('rentals.index') }}"><span class="logo" aria-hidden="true">NT</span><span>Nhà trọ</span></a>
        <nav aria-label="Quản trị">
            @php
                $activeGroup = match (true) {
                    request()->routeIs('rentals.reports.*') => 'overview',
                    request()->routeIs('rentals.invoices.*') || request()->routeIs('rentals.invoice.*') || request()->route('section') === 'invoices' => 'invoices',
                    request()->routeIs('rentals.room.assets.*') || request()->route('section') === 'rooms' => 'rooms',
                    request()->routeIs('rentals.residents.*') || request()->routeIs('rentals.lease.*') || request()->routeIs('rentals.deposit.*') || in_array(request()->route('section'), ['leases', 'tenants', 'requests'], true) => 'leases',
                    in_array(request()->route('section'), ['repairs', 'maintenance'], true) => 'repairs',
                    request()->routeIs('rentals.announcements.*') || in_array(request()->route('section'), ['community', 'parcels'], true) => 'announcements',
                    request()->routeIs('rentals.audit-logs.*') => 'audit-logs',
                    default => 'overview',
                };
                $counts = $adminCounts ?? [];
                $navGroups = [
                    'TỔNG QUAN & TÀI CHÍNH' => [
                        ['overview', 'Tổng quan & Báo cáo', route('rentals.index'), 0],
                        ['invoices', 'Hóa đơn & Thu tiền', route('rentals.section', ['section' => 'invoices']), (int) ($counts['unpaid_invoices'] ?? 0)],
                    ],
                    'PHÒNG & CƯ DÂN' => [
                        ['rooms', 'Phòng & Tài sản', route('rentals.section', ['section' => 'rooms']), 0],
                        ['leases', 'Hợp đồng & Cư dân', route('rentals.section', ['section' => 'leases']), (int) ($counts['pending_requests'] ?? 0) + (int) ($counts['pending_residents'] ?? 0)],
                    ],
                    'VẬN HÀNH & HỆ THỐNG' => [
                        ['repairs', 'Bảo trì & Sửa chữa', route('rentals.section', ['section' => 'repairs']), (int) ($counts['pending_repairs'] ?? 0)],
                        ['announcements', 'Cộng đồng & Thông báo', route('rentals.announcements.index'), (int) ($counts['pending_community'] ?? 0)],
                        ['audit-logs', 'Nhật ký quản trị', route('rentals.audit-logs.index'), 0],
                    ],
                ];
            @endphp
            @foreach($navGroups as $groupTitle => $items)
                <div class="nav-group">
                    <p>{{ $groupTitle }}</p>
                    @foreach($items as [$key, $label, $href, $badgeCount])
                        <a href="{{ $href }}" @if($activeGroup === $key) aria-current="page" @endif>
                            <span>{{ $label }}</span>
                            @if($badgeCount > 0)
                                <span class="nav-badge">{{ $badgeCount }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endforeach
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
