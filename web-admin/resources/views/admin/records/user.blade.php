@extends('admin.shell')
@section('title', $user->full_name)
@section('content')
<section class="panel operation-panel">
    <header><h2>Tài khoản</h2><span>{{ $user->is_active ? 'Đang hoạt động' : 'Đã khóa' }}</span></header>
    <div class="inset-note">{{ $user->email }} · Telegram {{ $user->telegram_chat_id ? 'đã liên kết' : 'chưa liên kết' }} · Lịch .ics {{ $user->ical_token ? 'đã bật' : 'chưa bật' }}</div>
    <div class="inset-note">Email chuyển tiếp: {{ $user->inbound_email_alias ?? 'Chưa cấp' }}</div>
    @if ($user->role === 'user' && auth()->user()->isSuperAdmin() && !$user->inbound_email_alias && config('integrations.inbound_domain'))
        {{-- Gửi POST đến SystemController::alias() để cấp email chuyển tiếp. --}}
        <form class="inset-note" method="post" action="{{ route('settings.alias', $user) }}">@csrf<button>Cấp email chuyển tiếp</button></form>
    @endif
    @if ($user->role === 'user' && auth()->user()->isSuperAdmin())
        {{-- Gửi POST đến RecordController::toggleUser() để khóa hoặc mở khóa tài khoản. --}}
        <form class="inset-note" method="post" action="{{ route('record.user.toggle', $user) }}">@csrf
            <button class="secondary">{{ $user->is_active ? 'Khóa tài khoản' : 'Mở khóa tài khoản' }}</button>
        </form>
    @endif
</section>
<section class="panel operation-panel">
    {{-- Mở biểu mẫu thêm gói cho người dùng đang xem. --}}
    <header><h2>Gói của người dùng ({{ $subscriptions->count() }})</h2><a class="primary" href="{{ route('subscription.create', $user) }}">Thêm gói</a></header>
    @forelse ($subscriptions as $subscription)
        {{-- Mở trang Chi tiết gói theo ID. --}}
        <div class="summary"><a href="{{ route('record.subscription', $subscription) }}">{{ $subscription->service_name }}</a><span>{{ $subscription->plan_name }}</span></div>
    @empty <p class="empty">Chưa có gói đăng ký.</p> @endforelse
</section>
<section class="panel">
    <header><h2>Yêu cầu hỗ trợ</h2></header>
    @foreach ($groups as $group)<div class="inset-note">Nhóm do khách quản lý: {{ $group->group_name }}</div>@endforeach
    @foreach ($cases as $case)
        <div class="inset-note">
            <strong>{{ $case->subject }}</strong><p>{{ $case->body }}</p>
            @if ($case->closed_at)
                <p>Đã xử lý · {{ $case->resolution }}</p>
            @else
                {{-- Gửi POST đến RecordController::closeCase() để đóng yêu cầu hỗ trợ. --}}
                <form class="fields" method="post" action="{{ route('record.case.close', $case) }}">@csrf
                    <label>Kết quả xử lý <textarea name="resolution" maxlength="700" required></textarea></label>
                    <div><button>Đóng yêu cầu</button></div>
                </form>
            @endif
        </div>
    @endforeach
    @if ($user->role === 'user')
        {{-- Gửi POST đến RecordController::openCase() để tạo yêu cầu hỗ trợ. --}}
        <form class="fields editor" method="post" action="{{ route('record.case.open', $user) }}">@csrf
            <label>Tiêu đề <input name="subject" value="{{ old('subject') }}" required maxlength="120"></label>
            <label class="wide">Ghi chú nội bộ <textarea name="body" required maxlength="900">{{ old('body') }}</textarea></label>
            <div class="wide"><button class="primary">Tạo yêu cầu hỗ trợ</button></div>
        </form>
    @endif
</section>
@endsection
