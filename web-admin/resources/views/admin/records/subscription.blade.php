@extends('admin.shell')
@section('title', $subscription->service_name)
@section('content')
<section class="panel operation-panel">
    {{-- Mở hồ sơ người dùng liên quan. --}}
    <header><h2 class="service-name"><x-service-logo :name="$subscription->service_name" :logo="$subscription->template?->logo_url" />Chi tiết gói</h2><a href="{{ route('record.user', $owner) }}">{{ $owner->full_name }}</a></header>
    <div class="summary"><span>Gói cước</span><strong>{{ $subscription->plan_name ?? '—' }}</strong></div>
    <div class="summary"><span>Số tiền</span><strong>{{ $subscription->amount }} {{ $subscription->currency }}</strong></div>
    <div class="summary"><span>Bắt đầu kỳ</span><strong>{{ $subscription->started_on ?? 'Chưa ghi nhận' }}</strong></div>
    <div class="summary"><span>Ngày đến hạn</span><strong>{{ $subscription->next_billing_date ?? '—' }}</strong></div>
    <div class="summary"><span>Thời gian còn lại</span><strong>{{ match (true) {
        $daysLeft === null => 'Chưa có ngày đến hạn',
        $daysLeft < 0 => 'Quá hạn '.abs($daysLeft).' ngày',
        $daysLeft === 0 => 'Đến hạn hôm nay',
        default => 'Còn '.$daysLeft.' ngày',
    } }}</strong></div>
    <div class="summary"><span>Khách nhận thông báo</span><div><strong>{{ $owner->full_name }}</strong><small>{{ $owner->email }}</small></div></div>
    <div class="summary"><span>Nhắc hạn kỳ này</span><strong>{{ $reminder ? 'Đã tạo · '.$reminder->created_at?->format('d/m/Y H:i') : 'Chưa tạo' }}</strong></div>
    <div class="summary"><span>Trạng thái</span><strong>{{ ['pending'=>'Chờ duyệt','active'=>'Đang theo dõi','paused'=>'Tạm dừng','cancelled'=>'Đã hủy','expired'=>'Hết hạn'][$subscription->status] ?? $subscription->status }}</strong></div>
    <div class="actions inset-note">
        @if ($subscription->status === 'pending')
            {{-- Gửi POST đến SubscriptionController::approve() và trở về chi tiết gói. --}}
            <form method="post" action="{{ route('subscription.approve', $subscription) }}">@csrf
                <button class="primary">Duyệt gói đăng ký</button>
            </form>
        @endif
        {{-- Mở biểu mẫu sửa thông tin gói. --}}
        <a class="secondary" href="{{ route('subscription.edit', $subscription) }}">Sửa thông tin gói</a>
        @if ($url = $subscription->cancellationUrl())
            {{-- Mở đường dẫn bên ngoài trong tab mới. --}}
            <a class="secondary" href="{{ $url }}" target="_blank" rel="noopener noreferrer">Mở trang hủy chính thức</a>
        @endif
        {{-- Hiện nút nhắc khi kỳ còn hợp lệ, khách còn hoạt động và chưa có thông báo. --}}
        @if ($subscription->status === 'active' && $daysLeft !== null && $daysLeft >= 0 && $owner->is_active && !$reminder)
            {{-- Gửi POST đến RecordController::remind() để tạo nhắc hạn cho chủ gói. --}}
            <form method="post" action="{{ route('record.subscription.remind', $subscription) }}">@csrf<button>Tạo nhắc hạn cho khách này</button></form>
        @endif
        @if (in_array($subscription->status, ['active', 'paused']))
            {{-- Sau xác nhận, gửi POST đến RecordController::cancel() để hủy theo dõi. --}}
            <form method="post" action="{{ route('record.subscription.cancel', $subscription) }}" data-confirm="Hủy theo dõi gói này trong BillTrack?">@csrf
                <button class="danger">Hủy theo dõi trong BillTrack</button>
            </form>
        @endif
    </div>
</section>
<section class="panel operation-panel">
    <header><h2>Mốc nhắc tự động</h2></header>
    {{-- Gửi PATCH đến RecordController::updateReminder() để lưu mốc nhắc. --}}
    <form class="fields editor" method="post" action="{{ route('record.subscription.reminder', $subscription) }}">@csrf @method('PATCH')
        <label>Nhắc trước bao nhiêu ngày <input type="number" name="reminder_days" min="0" max="90" value="{{ old('reminder_days', $subscription->reminder_days) }}"></label>
        <p class="muted">Nhập 0 để nhắc đúng ngày hoặc để trống để tắt.</p>
        <div class="wide"><button>Lưu mốc nhắc</button></div>
    </form>
</section>
@if ($subscription->status === 'active')
<section class="panel">
    <header><h2>Chia hóa đơn</h2></header>
    {{-- Gửi POST đến RecordController::split() để chia đều chi phí. --}}
    <form class="fields editor" method="post" action="{{ route('record.subscription.split', $subscription) }}">@csrf
        <label>Tên nhóm <input name="name" value="{{ old('name', $subscription->service_name) }}" required maxlength="120"></label>
        <label class="wide">Tên thành viên, mỗi người một dòng <textarea name="members" required maxlength="1200" rows="4">{{ old('members') }}</textarea></label>
        <div class="wide"><button class="primary">Chia đều số tiền</button></div>
    </form>
</section>
@endif
@endsection
