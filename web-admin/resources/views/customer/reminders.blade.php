@extends('layouts.admin')
@section('title', 'Gói đăng ký và thông báo')
@push('styles')
    <link rel="stylesheet" href="{{ asset('customer.css') }}">
@endpush

@section('body')
<div class="customer-portal">
    <header class="customer-header">
        {{-- Mở trang nhắc hạn của khách. --}}
        <a class="brand" href="{{ route('customer.reminders') }}"><x-site-brand :branding="$branding" /></a>
        {{-- Gửi POST đến LoginController::logout() để kết thúc phiên. --}}
        <form method="post" action="{{ route('logout') }}">@csrf<button>Đăng xuất</button></form>
    </header>
    <main class="customer-main">
        <section class="customer-hero">
            <p>Xin chào, {{ auth()->user()->full_name }}</p>
            <h1>Gói đăng ký và thông báo</h1>
            @if ($branding->tagline)<p>{{ $branding->tagline }}</p>@endif
            <div class="customer-hero-actions"><a href="#customer-plans">Xem gói của tôi</a><a href="#customer-notices">Xem thông báo</a></div>
        </section>
        <div class="customer-metrics">
            <div><strong>{{ $subscriptions->total() }}</strong><span>Gói đang quản lý</span></div>
            <div><strong>{{ $upcoming }}</strong><span>Đến hạn trong 7 ngày</span></div>
            <div><strong>{{ $rows->total() }}</strong><span>Thông báo đã nhận</span></div>
        </div>
        @if (session('status'))<p class="status" role="status">{{ session('status') }}</p>@endif
        @include('admin.errors')
        <section class="panel operation-panel">
            <header><h2>Gửi gói đã đăng ký</h2></header>
            <form class="fields editor" method="post" action="{{ route('customer.subscription.submit') }}">
                @csrf
                @include('components.subscription-fields')
                <div class="wide"><button class="primary">Gửi admin duyệt</button></div>
            </form>
        </section>
        @if ($pending->total())
            <section class="panel operation-panel">
                <header><h2>Gói chờ duyệt ({{ $pending->total() }})</h2></header>
                @foreach ($pending as $plan)
                    <div class="summary"><strong>{{ $plan->service_name }}</strong><span class="badge">Chờ duyệt</span></div>
                @endforeach
                @include('admin.pagination', ['rows' => $pending])
            </section>
        @endif
        <section class="customer-section" id="customer-plans" aria-labelledby="customer-plans-title">
            <h2 id="customer-plans-title">Gói của tôi</h2>
            <p class="muted">Nhập từ 0 đến 90 ngày. Nhập 0 để nhắc đúng ngày, hoặc để trống để tắt nhắc tự động.</p>
            <div class="customer-plan-grid">
                @forelse ($subscriptions as $subscription)
                    @php
                        $brand = $subscription->template?->brand_color;
                        $accent = is_string($brand) && preg_match('/^#[0-9a-f]{6}$/iD', $brand) ? $brand : '#7c4bb5';
                        $state = $subscription->status === 'paused' ? 'paused' : ($subscription->is_free_trial ? 'trial' : 'active');
                    @endphp
                    <article class="customer-plan" style="--service-accent: {{ $accent }}">
                        <div class="customer-plan-heading">
                            <x-service-logo :name="$subscription->service_name" :logo="$subscription->template?->logo_url" />
                            <div><h3>{{ $subscription->service_name }}</h3>@if ($subscription->plan_name)<small>{{ $subscription->plan_name }}</small>@endif</div>
                        </div>
                        <div class="customer-plan-meta">
                            <strong>{{ rtrim(rtrim(number_format((float) $subscription->amount, 4, ',', '.'), '0'), ',') }} {{ $subscription->currency === 'VND' ? '₫' : $subscription->currency }}</strong>
                            <span class="customer-tag customer-tag-{{ $state }}">{{ ['trial' => 'Dùng thử', 'paused' => 'Tạm dừng', 'active' => 'Đang theo dõi'][$state] }}</span>
                        </div>
                        @if ($subscription->started_on)<p class="muted">Bắt đầu kỳ {{ \Illuminate\Support\Carbon::parse($subscription->started_on)->format('d/m/Y') }}</p>@endif
                        <p class="muted">{{ $subscription->next_billing_date ? 'Đến hạn ngày '.\Illuminate\Support\Carbon::parse($subscription->next_billing_date)->format('d/m/Y') : 'Chưa có ngày gia hạn' }}</p>
                        {{-- Gửi PATCH đến ReminderController::update() để lưu mốc nhắc. --}}
                        <form class="reminder-form" method="post" action="{{ route('customer.reminders.update', $subscription) }}">
                            @csrf @method('PATCH')
                            <label>Nhắc trước (ngày) <input type="number" min="0" max="90" name="reminder_days" value="{{ $subscription->reminder_days }}"></label>
                            <button class="primary">Lưu mốc</button>
                        </form>
                        @if ($url = $subscription->cancellationUrl())
                            {{-- Mở đường dẫn bên ngoài trong tab mới. --}}
                            <a class="customer-cancel" href="{{ $url }}" target="_blank" rel="noopener noreferrer">Hướng dẫn hoặc trang hủy chính thức</a>
                        @endif
                    </article>
                @empty <p class="customer-empty">Bạn chưa có gói đang theo dõi.</p> @endforelse
            </div>
            @include('admin.pagination', ['rows' => $subscriptions])
        </section>
        <section class="panel operation-panel">
            <header><h2>Thêm hóa đơn cần bóc tách</h2></header>
            @if (auth()->user()->inbound_email_alias)<p class="inset-note">Email chuyển tiếp: {{ auth()->user()->inbound_email_alias }}</p>@endif
            {{-- Gửi POST đến InvoiceController::submit() để tiếp nhận hóa đơn. --}}
            <form class="fields editor" method="post" enctype="multipart/form-data" action="{{ route('customer.invoice') }}">@csrf
                <label class="wide">Văn bản hóa đơn <textarea name="text" maxlength="10000">{{ old('text') }}</textarea></label>
                <label class="wide">Ảnh hóa đơn <input type="file" name="image" accept="image/png,image/jpeg,image/webp"></label>
                <div class="wide"><button>Gửi hóa đơn</button></div>
            </form>
        </section>
        <section class="customer-section" id="customer-notices" aria-labelledby="customer-notices-title">
            <h2 id="customer-notices-title">Thông báo của tôi</h2>
            <div class="customer-notices">
                @forelse ($rows as $notice)
                    @php($kind = in_array($notice->kind, ['trial', 'price'], true) ? $notice->kind : 'renewal')
                    <article class="customer-notice customer-notice-{{ $kind }}">
                        @if ($notice->subscription)
                            <x-service-logo :name="$notice->subscription->service_name" :logo="$notice->subscription->template?->logo_url" />
                        @endif
                        <div><h3>{{ $notice->title }}</h3><p>{{ $notice->body }}</p><small>{{ $notice->created_at?->format('d/m/Y H:i') }}</small></div>
                        @if ($notice->action_url)
                            {{-- Mở đường dẫn bên ngoài trong tab mới. --}}
                            <a class="secondary" href="{{ $notice->action_url }}" target="_blank" rel="noopener noreferrer">Mở trang hủy chính thức</a>
                        @endif
                    </article>
                @empty <p class="customer-empty">Chưa có thông báo.</p> @endforelse
            </div>
            @include('admin.pagination')
        </section>
        @if ($branding->support_email)<p class="inset-note">Hỗ trợ · <a href="mailto:{{ $branding->support_email }}">{{ $branding->support_email }}</a></p>@endif
    </main>
</div>
@endsection
