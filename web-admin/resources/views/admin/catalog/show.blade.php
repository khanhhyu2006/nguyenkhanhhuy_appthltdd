@extends('admin.shell')
@section('title', $record->name)
@section('content')
<div class="page-actions actions">
    {{-- Mở danh sách danh mục hiện tại. Form GET gửi từ khóa để lọc ngay trên danh sách. --}}
    <a href="{{ route('catalog', $section) }}">Về {{ mb_strtolower($config['title']) }}</a>
    {{-- Mở biểu mẫu sửa bản ghi theo ID. --}}
    <a class="primary" href="{{ route('catalog.edit', [$section, $record->id]) }}">Sửa thông tin</a>
</div>
<section class="panel operation-panel">
    <header><h2 class="service-name">
        @if ($section === 'templates')<x-service-logo :name="$record->name" :logo="$record->logo_url" />@endif
        {{ $config['title'] }}
    </h2></header>
    <div class="summary"><span>Đường dẫn</span><strong>{{ $record->slug }}</strong></div>
    <div class="summary"><span>Thứ tự hiển thị</span><strong>{{ $record->sort_order }}</strong></div>
    @if ($section === 'templates')
        <div class="summary"><span>Danh mục</span>
            @if ($category && auth()->user()->isSuperAdmin())
                {{-- Mở trang chi tiết mẫu dịch vụ hoặc danh mục theo ID. --}}
                <a href="{{ route('catalog.show', ['categories', $category->id]) }}">{{ $category->name }}</a>
            @else <strong>{{ $category?->name ?? '—' }}</strong> @endif
        </div>
        <div class="summary"><span>Trạng thái</span><span @class(['badge', 'active' => $record->is_active])>{{ $record->is_active ? 'Đang mở' : 'Đã ẩn' }}</span></div>
        <div class="summary"><span>Màu thương hiệu</span><strong>{{ $record->brand_color ?? '—' }}</strong></div>
        @if ($record->official_cancel_url && filter_var($record->official_cancel_url, FILTER_VALIDATE_URL) && in_array(parse_url($record->official_cancel_url, PHP_URL_SCHEME), ['http', 'https'], true))
            {{-- Mở đường dẫn bên ngoài trong tab mới. --}}
            <div class="summary"><a href="{{ $record->official_cancel_url }}" target="_blank" rel="noopener noreferrer">Mở trang hủy chính thức</a></div>
        @endif
        @foreach (['cancel_instructions' => 'Hướng dẫn hủy', 'perks' => 'Quyền lợi'] as $field => $label)
            @if (filled($record->{$field}))
                <div class="inset-note"><strong>{{ $label }}</strong><p style="white-space: pre-wrap">{{ $record->{$field} }}</p></div>
            @endif
        @endforeach
    @else
        <div class="summary"><span>Biểu tượng</span><strong>{{ $record->icon }}</strong></div>
        <div class="summary"><span>Mã màu</span><strong>{{ $record->color_hex }}</strong></div>
    @endif
</section>
@if ($section === 'templates')
<section class="panel">
    <header><h2>Các gói cước</h2><span>{{ count($plans) }} gói</span></header>
    @php($cycles = ['weekly' => 'Hằng tuần', 'monthly' => 'Hằng tháng', 'quarterly' => 'Hằng quý', 'yearly' => 'Hằng năm', 'custom' => 'Tùy chỉnh'])
    @forelse ($plans as $plan)
        <div class="summary"><div><strong>{{ $plan['name'] }}</strong><small>{{ $cycles[$plan['cycle']] ?? $plan['cycle'] }}@if ($plan['cycle'] === 'custom' && is_numeric($plan['custom_days'] ?? null)) · {{ $plan['custom_days'] }} ngày @endif</small></div>
            <strong>{{ rtrim(rtrim(number_format((float) $plan['amount'], 4, ',', '.'), '0'), ',') }} {{ $plan['currency'] === 'VND' ? '₫' : $plan['currency'] }}</strong></div>
    @empty <p class="empty">Chưa có gói cước.</p> @endforelse
</section>
@else
<section class="panel">
    <header><h2>Mẫu dịch vụ trong danh mục</h2><span>{{ $templates->total() }} mẫu</span></header>
    @forelse ($templates as $template)
        {{-- Mở trang chi tiết mẫu dịch vụ hoặc danh mục theo ID. --}}
        <div class="summary"><a class="service-name" href="{{ route('catalog.show', ['templates', $template->id]) }}"><x-service-logo :name="$template->name" :logo="$template->logo_url" />{{ $template->name }}</a>
            <span @class(['badge', 'active' => $template->is_active])>{{ $template->is_active ? 'Đang mở' : 'Đã ẩn' }}</span></div>
    @empty <p class="empty">Danh mục này chưa có mẫu dịch vụ.</p> @endforelse
    @include('admin.pagination', ['rows' => $templates])
</section>
@endif
@endsection
