{{-- Thanh chuyển nhanh giữa các mục phối hợp trong cùng một nhóm nghiệp vụ. --}}
@php
    $counts = $adminCounts ?? [];
    $groupMap = [
        'finance' => [
            ['label' => 'Danh sách hóa đơn', 'href' => route('rentals.section', ['section' => 'invoices']), 'active' => request()->route('section') === 'invoices', 'count' => (int) ($counts['unpaid_invoices'] ?? 0)],
            ['label' => 'Chốt điện nước hàng loạt', 'href' => route('rentals.invoices.batch'), 'active' => request()->routeIs('rentals.invoices.batch'), 'count' => 0],
            ['label' => 'Xuất báo cáo CSV', 'href' => route('rentals.reports.index'), 'active' => request()->routeIs('rentals.reports.*'), 'count' => 0],
        ],
        'leases' => [
            ['label' => 'Hợp đồng & Sổ cọc', 'href' => route('rentals.section', ['section' => 'leases']), 'active' => request()->route('section') === 'leases' || request()->routeIs('rentals.deposit.*'), 'count' => 0],
            ['label' => 'Người thuê', 'href' => route('rentals.section', ['section' => 'tenants']), 'active' => request()->route('section') === 'tenants', 'count' => 0],
            ['label' => 'CCCD & Tạm trú', 'href' => route('rentals.residents.index'), 'active' => request()->routeIs('rentals.residents.*'), 'count' => (int) ($counts['pending_residents'] ?? 0)],
            ['label' => 'Gia hạn & Trả phòng', 'href' => route('rentals.section', ['section' => 'requests']), 'active' => request()->route('section') === 'requests', 'count' => (int) ($counts['pending_requests'] ?? 0)],
        ],
        'maintenance' => [
            ['label' => 'Báo hỏng từ khách', 'href' => route('rentals.section', ['section' => 'repairs']), 'active' => request()->route('section') === 'repairs', 'count' => (int) ($counts['pending_repairs'] ?? 0)],
            ['label' => 'Lịch bảo trì định kỳ', 'href' => route('rentals.section', ['section' => 'maintenance']), 'active' => request()->route('section') === 'maintenance', 'count' => 0],
        ],
        'community' => [
            ['label' => 'Thông báo dãy trọ', 'href' => route('rentals.announcements.index'), 'active' => request()->routeIs('rentals.announcements.*'), 'count' => 0],
            ['label' => 'Tin thanh lý đồ & Cộng đồng', 'href' => route('rentals.section', ['section' => 'community']), 'active' => request()->route('section') === 'community', 'count' => (int) ($counts['pending_community'] ?? 0)],
            ['label' => 'Nhờ nhận hàng', 'href' => route('rentals.section', ['section' => 'parcels']), 'active' => request()->route('section') === 'parcels', 'count' => 0],
        ],
    ];
    $tabs = $groupMap[$group] ?? [];
@endphp
@if($tabs !== [])
    <nav class="subtabs" aria-label="Chuyển mục nhanh">
        @foreach($tabs as $tab)
            <a href="{{ $tab['href'] }}" @if($tab['active']) aria-current="page" @endif>
                <span>{{ $tab['label'] }}</span>
                @if(($tab['count'] ?? 0) > 0)
                    <span class="subtab-count">{{ $tab['count'] }}</span>
                @endif
            </a>
        @endforeach
    </nav>
@endif
