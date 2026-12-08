@extends('admin.shell')
@section('title', $title)
@section('content')
@php
    $sections = ['room' => 'rooms', 'lease' => 'leases', 'tenant' => 'tenants', 'invoice' => 'invoices', 'maintenance' => 'maintenance', 'repair' => 'repairs', 'request' => 'requests', 'community' => 'community'];
    $back = route('rentals.section', ['section' => $sections[$type]]);
    $roomLabel = fn ($room) => $room->building.' · '.$room->code;
    $leaseLabel = fn ($lease) => $roomLabel($lease->room).' · '.$lease->tenant;
@endphp
<p class="back-link"><a href="{{ $back }}">← Quay lại danh sách {{ strtolower($title) }}</a></p>
<section class="panel operation-panel record-page">
    <header><div><span class="eyebrow">HỒ SƠ QUẢN TRỊ</span><h2>{{ $title }}{{ $record ? ' · #'.$record->id : '' }}</h2></div></header>
    <div class="record-form">
    @if($type === 'room')
        <h3>{{ $record ? 'Thông tin phòng' : 'Tạo phòng mới' }}</h3>
        <form class="fields editor" method="post" action="{{ $record ? route('rentals.room.update', $record->id) : route('rentals.room') }}">@csrf @if($record) @method('PUT') @endif
            <label>Khu hoặc tòa nhà<input name="building" value="{{ old('building', $record?->building) }}" maxlength="100" required></label><label>Mã phòng<input name="code" value="{{ old('code', $record?->code) }}" maxlength="50" required></label>
            <label>Tiền phòng mỗi tháng (₫)<input type="number" name="rent" value="{{ old('rent', $record?->rent) }}" min="0" required></label><label>Giá điện (₫/kWh)<input type="number" name="electricity_rate" value="{{ old('electricity_rate', $record?->electricity_rate) }}" min="0" required></label><label>Giá nước (₫/m³)<input type="number" name="water_rate" value="{{ old('water_rate', $record?->water_rate) }}" min="0" required></label>
            <div><button class="primary">{{ $record ? 'Lưu thay đổi' : 'Tạo phòng' }}</button></div>
        </form>
        @if($record)
            <h3>Sổ tay và an toàn phòng</h3><form class="fields editor" method="post" action="{{ route('rentals.room.guide', $record->id) }}">@csrf
                <label>Tên Wi-Fi<input name="wifi_name" value="{{ $record->wifi_name }}" maxlength="100"></label><label>Mật khẩu Wi-Fi<input name="wifi_password" value="{{ $record->wifi_password }}" maxlength="150"></label><label>Liên hệ khẩn cấp<input name="emergency_contact_name" value="{{ $record->emergency_contact_name }}" maxlength="100"></label><label>Số điện thoại<input name="emergency_phone" value="{{ $record->emergency_phone }}" maxlength="30"></label><label class="wide">Hướng dẫn PCCC<textarea name="fire_safety_notes" maxlength="2000" rows="3">{{ $record->fire_safety_notes }}</textarea></label><label class="wide">Nội quy<textarea name="house_rules" maxlength="3000" rows="3">{{ $record->house_rules }}</textarea></label><div><button>Lưu sổ tay</button></div>
            </form>
            <form method="post" action="{{ route('rentals.room.delete', $record->id) }}" data-confirm="Xóa phòng này? Phòng có hợp đồng hoặc lịch bảo trì sẽ được giữ lại.">@csrf @method('DELETE')<button class="danger">Xóa phòng</button></form>
        @endif
    @elseif($type === 'lease')
        <h3>{{ $record ? 'Thông tin hợp đồng' : 'Tạo hợp đồng mới' }}</h3>
        <form class="fields editor" method="post" action="{{ $record ? route('rentals.lease.update', $record->id) : route('rentals.lease') }}">@csrf @if($record) @method('PUT') @endif
            <label>Phòng<select name="room_id" required>@foreach($rooms as $room)<option value="{{ $room->id }}" @selected(old('room_id', $record?->room_id) == $room->id)>{{ $roomLabel($room) }}</option>@endforeach</select></label><label>Người đứng tên<input name="tenant" value="{{ old('tenant', $record?->tenant) }}" maxlength="150" required></label>
            <label>Bắt đầu<input type="date" name="starts_on" value="{{ old('starts_on', $record?->starts_on?->format('Y-m-d')) }}" required></label><label>Kết thúc<input type="date" name="ends_on" value="{{ old('ends_on', $record?->ends_on?->format('Y-m-d')) }}" required></label><label>Tiền cọc (₫)<input type="number" name="deposit" value="{{ old('deposit', $record?->deposit ?? 0) }}" min="0" required></label><div><button class="primary">{{ $record ? 'Lưu hợp đồng' : 'Tạo hợp đồng' }}</button></div>
        </form>
        @if($record)
            <h3>Tài khoản người thuê chính</h3><p class="muted">Email: {{ $record->tenantUser?->email ?? 'Chưa liên kết tài khoản' }}</p><form class="search" method="post" action="{{ route('rentals.tenant.link', $record->id) }}">@csrf<input type="email" name="email" value="{{ $record->tenantUser?->email }}" placeholder="Email tài khoản người thuê" required><button>Liên kết / cập nhật</button></form>
            <h3>Thành viên ở ghép</h3>
            @forelse($record->members as $member)<div class="member-line"><span>{{ $member->full_name }} · {{ $member->email ?: 'Chưa có email' }} · vào {{ $member->joined_on?->format('Y-m-d') }}{{ $member->left_on ? ' · đã rời '.$member->left_on->format('Y-m-d') : '' }}</span>@if(!$member->left_on)<form method="post" action="{{ route('rentals.lease.member.leave', [$record->id, $member->id]) }}" data-confirm="Ghi nhận người này đã rời phòng?">@csrf<button class="secondary">Đánh dấu đã rời</button></form>@endif</div>
            @empty<p class="empty">Chưa có thành viên ở ghép.</p>@endforelse
            <form class="fields editor" method="post" action="{{ route('rentals.lease.member', $record->id) }}">@csrf<label>Họ tên<input name="full_name" maxlength="150" required></label><label>Email app (không bắt buộc)<input type="email" name="email" maxlength="191"></label><label>Số điện thoại<input name="phone" maxlength="30"></label><label>Ngày vào ở<input type="date" name="joined_on" min="{{ $record->starts_on->format('Y-m-d') }}" max="{{ $record->ends_on->format('Y-m-d') }}" value="{{ today()->max($record->starts_on)->min($record->ends_on)->format('Y-m-d') }}" required></label><div><button>Thêm thành viên</button></div></form>
            <form method="post" action="{{ route('rentals.lease.delete', $record->id) }}" data-confirm="Xóa hợp đồng? Hợp đồng có hóa đơn hoặc hoạt động liên quan sẽ được giữ lại.">@csrf @method('DELETE')<button class="danger">Xóa hợp đồng</button></form>
        @endif
    @elseif($type === 'tenant')
        <h3>Người thuê chính · {{ $record->tenant }}</h3><p>Phòng: {{ $leaseLabel($record) }}</p><p>Thời hạn: {{ $record->starts_on->format('Y-m-d') }} – {{ $record->ends_on->format('Y-m-d') }}</p><p>Tài khoản: {{ $record->tenantUser?->email ?? 'Chưa liên kết' }}</p>
        <form class="search" method="post" action="{{ route('rentals.tenant.link', $record->id) }}">@csrf<input type="email" name="email" value="{{ $record->tenantUser?->email }}" placeholder="Email tài khoản người thuê" required><button>Liên kết / cập nhật tài khoản</button></form>
        <h3>Người ở ghép</h3>@forelse($record->members as $member)<p>{{ $member->full_name }} · {{ $member->email ?: 'Chưa có email' }} · {{ $member->left_on ? 'Đã rời '.$member->left_on->format('Y-m-d') : 'Đang ở' }}</p>@empty<p>Chưa ghi nhận thành viên ở ghép.</p>@endforelse
        <a class="button-link" href="{{ route('rentals.record.show', ['type' => 'lease', 'record' => $record->id]) }}">Quản lý hợp đồng và thành viên</a>
    @elseif($type === 'invoice')
        <h3>Phiếu {{ $record ? '#'.$record->id : 'mới' }}</h3>
        @if($record)<p>Hợp đồng: {{ $leaseLabel($record->lease) }} · Trạng thái: {{ $record->paid_at ? 'Đã thu '.$record->paid_at : 'Chưa thu' }}</p>@endif
        <form class="fields editor" method="post" action="{{ $record ? route('rentals.invoice.update', $record->id) : route('rentals.invoice') }}">@csrf @if($record) @method('PUT') @endif
            <label>Hợp đồng<select name="lease_id" required>@foreach($leases as $lease)<option value="{{ $lease->id }}" @selected(old('lease_id', $record?->lease_id) == $lease->id)>{{ $leaseLabel($lease) }}</option>@endforeach</select></label><label>Kỳ thu<input type="month" name="period" value="{{ old('period', $record?->period?->format('Y-m')) }}" required></label><label>Hạn thanh toán<input type="date" name="due_on" value="{{ old('due_on', $record?->due_on?->format('Y-m-d')) }}" required></label><label>Điện (kWh)<input type="number" name="electricity" value="{{ old('electricity', $record?->electricity ?? 0) }}" min="0" required></label><label>Nước (m³)<input type="number" name="water" value="{{ old('water', $record?->water ?? 0) }}" min="0" required></label><label>Phí dịch vụ (₫)<input type="number" name="service_cost" value="{{ old('service_cost', $record?->service_cost ?? 0) }}" min="0" required></label><div><button class="primary">{{ $record ? 'Lưu phiếu' : 'Tạo phiếu thu' }}</button></div>
        </form>
        @if($record && !$record->paid_at)<div class="row-actions"><form method="post" action="{{ route('rentals.paid', $record->id) }}">@csrf<button>Xác nhận đã thu</button></form><form method="post" action="{{ route('rentals.invoice.delete', $record->id) }}" data-confirm="Xóa phiếu chưa thanh toán?">@csrf @method('DELETE')<button class="danger">Xóa phiếu</button></form></div>@elseif($record)<p class="muted">Phiếu đã thanh toán được khóa để giữ lịch sử.</p>@endif
    @elseif($type === 'maintenance')
        <h3>{{ $record ? 'Thông tin lịch bảo trì' : 'Tạo lịch bảo trì' }}</h3>@if($record)<p>Phòng: {{ $roomLabel($record->room) }} · Trạng thái: {{ $record->completed_at ? 'Đã hoàn tất '.$record->completed_at : 'Đang chờ' }}</p>@endif
        <form class="fields editor" method="post" action="{{ $record ? route('rentals.maintenance.update', $record->id) : route('rentals.maintenance.schedule') }}">@csrf @if($record) @method('PUT') @endif
            @if(!$record)<label>Phòng<select name="room_id">@foreach($rooms as $room)<option value="{{ $room->id }}">{{ $roomLabel($room) }}</option>@endforeach</select></label>@endif<label>Công việc<input name="description" value="{{ old('description', $record?->description) }}" maxlength="255" required></label><label>Ngày dự kiến<input type="date" name="scheduled_on" value="{{ old('scheduled_on', $record?->scheduled_on?->format('Y-m-d')) }}" required></label><div><button class="primary">{{ $record ? 'Lưu lịch' : 'Tạo lịch' }}</button></div>
        </form>
        @if($record && !$record->completed_at)<div class="row-actions"><form class="actions" method="post" action="{{ route('rentals.maintenance.finish', $record->id) }}">@csrf<label>Chi phí hoàn thành<input type="number" name="cost" value="0" min="0" required></label><button>Đánh dấu hoàn tất</button></form><form method="post" action="{{ route('rentals.maintenance.delete', $record->id) }}" data-confirm="Xóa lịch bảo trì này?">@csrf @method('DELETE')<button class="danger">Xóa lịch</button></form></div>@elseif($record)<p>Chi phí đã ghi nhận: {{ number_format($record->cost, 0, ',', '.') }} ₫</p>@endif
    @elseif($type === 'repair')
        <h3>{{ $record->title }}</h3><p>Phòng: {{ $leaseLabel($record->lease) }}</p><p>Người gửi: {{ $record->tenant?->full_name ?? 'Tài khoản đã xóa' }} · {{ $record->created_at }}</p><div class="record-description">{{ $record->description }}</div><p>Trạng thái: {{ ['submitted' => 'Mới gửi', 'accepted' => 'Đã tiếp nhận', 'scheduled' => 'Thợ đang đến', 'completed' => 'Đã sửa xong'][$record->status] ?? $record->status }}</p>
        @if($record->status !== 'completed')<form method="post" action="{{ route('rentals.repair.advance', $record->id) }}">@csrf<input type="hidden" name="status" value="{{ $record->status }}"><button class="primary">{{ ['submitted' => 'Tiếp nhận', 'accepted' => 'Báo thợ đang đến', 'scheduled' => 'Xác nhận đã sửa'][$record->status] }}</button></form>@endif
    @elseif($type === 'request')
        <h3>{{ $record->request_type === 'renew' ? 'Xin gia hạn' : 'Dự kiến trả phòng' }}</h3><p>{{ $leaseLabel($record->lease) }} · Người gửi {{ $record->tenant?->full_name ?? 'Tài khoản đã xóa' }}</p><p>Ngày dự kiến: {{ $record->requested_date->format('Y-m-d') }} · Gửi lúc {{ $record->created_at }}</p><div class="record-description">{{ $record->note ?: 'Không có ghi chú.' }}</div><p>Trạng thái: {{ ['pending' => 'Chờ phản hồi', 'accepted' => 'Đã đồng ý', 'declined' => 'Đã từ chối'][$record->status] ?? $record->status }}</p>@if($record->owner_reply)<p>Phản hồi trước: {{ $record->owner_reply }}</p>@endif
        @if($record->status === 'pending')<form class="fields editor" method="post" action="{{ route('rentals.lease-request.reply', $record->id) }}">@csrf<label class="wide">Phản hồi<textarea name="owner_reply" maxlength="1000" rows="4"></textarea></label><div class="row-actions"><button name="status" value="accepted">Đồng ý</button><button class="secondary" name="status" value="declined">Từ chối</button></div></form>@endif
    @elseif($type === 'community')
        <h3>{{ $record->title }}</h3><p>{{ $record->kind }} · {{ $record->lease->room->building }} · {{ $record->lease->room->code }} · {{ $record->author?->full_name }}</p><div class="record-description">{{ $record->body }}</div>@if($record->price !== null)<p>Giá: {{ $record->price === 0 ? 'Miễn phí' : number_format($record->price, 0, ',', '.').' ₫' }}</p>@endif<p>Trạng thái: {{ ['pending' => 'Chờ duyệt', 'active' => 'Đang hiển thị', 'rejected' => 'Đã từ chối', 'closed' => 'Đã đóng'][$record->status] ?? $record->status }}</p>
        @if($record->images->isNotEmpty())<div class="post-images">@foreach($record->images as $img)<a href="{{ route('api.v1.community-images.show', ['token' => $img->token]) }}" target="_blank" rel="noopener"><img src="{{ route('api.v1.community-images.show', ['token' => $img->token]) }}" alt="{{ $record->title }}"></a>@endforeach</div>@endif
        @if($record->status === 'pending')<form class="fields editor" method="post" action="{{ route('rentals.community.moderate', $record->id) }}">@csrf<label class="wide">Ghi chú<input name="moderation_note" maxlength="500"></label><div class="row-actions"><button name="status" value="active">Duyệt tin</button><button class="secondary" name="status" value="rejected">Từ chối</button></div></form>@endif
    @endif
    </div>
</section>
@endsection
