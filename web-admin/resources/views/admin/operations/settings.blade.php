@extends('admin.shell')
@section('title', 'Cấu hình và tác vụ')
@section('content')
{{-- Mở trang Nhận diện thương hiệu. --}}
<div class="page-actions"><a class="primary" href="{{ route('settings.branding') }}">Nhận diện thương hiệu</a></div>
<section class="panel operation-panel"><header><h2>Tích hợp</h2></header>
    @foreach ($integrations as $name => $configured)
        <div class="summary"><span>{{ $name }}</span><strong>{{ $configured ? 'Đã cấu hình' : 'Chưa cấu hình' }}</strong></div>
    @endforeach
    <p class="inset-note">Khóa kết nối được thiết lập trên máy chủ qua biến môi trường. Giao diện chỉ hiển thị trạng thái cấu hình.</p>
    @if (auth()->user()->totp_secret)
        {{-- Gửi POST đến AdminSecurityController::token() để tạo token chỉ đọc. --}}
        <form class="fields editor" method="post" action="{{ route('operations.token') }}">@csrf
            <label>Xác nhận mật khẩu <input name="password" type="password" required></label>
            <div><button>Tạo token API chỉ đọc</button></div>
        </form>
        @if (session('issued_token'))<p class="inset-note">Token chỉ hiện một lần <code>{{ session('issued_token') }}</code></p>@endif
    @endif
</section>
<section class="panel operation-panel"><header><h2>Hàng đợi</h2><span>{{ config('queue.default') }}</span></header>
    <p class="inset-note">Lịch kiểm tra gia hạn mỗi 15 phút. Tác vụ hàng đợi cần tiến trình worker.</p>
    @forelse ($jobs as $job)<div class="summary"><span>#{{ $job->id }} · {{ $job->queue }}</span><span>{{ $job->attempts }} lần thử</span></div>
    @empty <p class="empty">Không có tác vụ đang chờ.</p> @endforelse
    @if ($failed->isNotEmpty())
    {{-- Gửi POST đến SystemController::retry() để chạy lại tác vụ đã chọn. --}}
    <form class="fields editor" method="post" action="{{ route('settings.retry') }}">@csrf
        @foreach ($failed as $job)<label class="check-label"><input type="checkbox" name="ids[]" value="{{ $job->uuid }}"> {{ $job->queue }} · {{ $job->failed_at }}</label>@endforeach
        <div class="wide"><button>Chạy lại mục đã chọn</button></div>
    </form>
    @else <p class="inset-note">Không có tác vụ thất bại.</p> @endif
</section>
{{-- Gửi POST đến SystemController::rates() để đồng bộ tỷ giá. --}}
<section class="panel"><header><h2>Lịch sử tỷ giá gần đây</h2><form method="post" action="{{ route('settings.rates') }}">@csrf<button>Đồng bộ tỷ giá</button></form></header>
    @forelse ($rates as $rate)<div class="summary"><span>{{ $rate->currency_code }} · {{ $rate->source_bank }}</span><span>{{ $rate->rate_to_vnd }} ₫ · {{ $rate->fetched_at }}</span></div>
    @empty <p class="empty">Chưa có tỷ giá.</p> @endforelse
</section>
@endsection
