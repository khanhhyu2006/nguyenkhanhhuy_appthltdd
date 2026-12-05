@extends('admin.shell')
@section('title', $titles[$section])
@section('content')
@php
    $roomNames = $rooms->mapWithKeys(fn ($room) => [$room->id => $room->building.' · '.$room->code]);
    $leaseNames = $leases->mapWithKeys(fn ($lease) => [$lease->id => $roomNames[$lease->room_id].' · '.$lease->tenant]);
    $today = today()->toDateString();
    $occupied = $leases->filter(fn ($lease) => $lease->starts_on <= $today && $lease->ends_on >= $today)->keyBy('room_id');
@endphp
@if($section === 'overview')
<div class="metrics">
    <div class="panel metric"><strong>{{ $occupied->count() }}/{{ $rooms->count() }}</strong>Phòng đang ở</div>
    <div class="panel metric"><strong>{{ $invoices->whereNull('paid_at')->count() }}</strong>Phiếu chưa thu</div>
    <div class="panel metric"><strong>{{ number_format($collected, 0, ',', '.') }} ₫</strong>Đã thu tháng này</div>
    <div class="panel metric"><strong>{{ number_format($collected - $maintenanceCost, 0, ',', '.') }} ₫</strong>Thực thu sau chi bảo trì tháng này</div>
</div>
<section class="panel operation-panel">
    <header><h2>Các khu vực quản lý</h2></header>
    <div class="admin-shortcuts">
        @foreach([
            ['rooms', 'Phòng trọ', 'Sơ đồ phòng và thông tin an toàn'], ['tenants', 'Người thuê', 'Tài khoản được liên kết'],
            ['leases', 'Hợp đồng', 'Thời hạn thuê và tiền cọc'], ['invoices', 'Hóa đơn & công nợ', 'Lập phiếu và ghi nhận đã thu'],
            ['maintenance', 'Bảo trì', 'Lịch bảo trì và chi phí'], ['repairs', 'Báo hỏng / sửa chữa', 'Theo dõi tiến độ sửa chữa'],
            ['requests', 'Yêu cầu gia hạn', 'Phản hồi đề nghị của người thuê'],
        ] as [$key, $label, $description])
            <a href="{{ route('rentals.section', ['section' => $key]) }}"><strong>{{ $label }}</strong><span>{{ $description }}</span></a>
        @endforeach
    </div>
</section>
@endif
@if($section === 'rooms')
<section class="panel operation-panel">
    <header><h2>Sơ đồ phòng</h2></header>
    <div class="directory-grid inset-note">
        @forelse($rooms as $room)
            @php($lease = $occupied->get($room->id))
            <article class="panel metric">
                <b>{{ $roomNames[$room->id] }}</b>
                <span @class(['badge', 'active' => $lease, 'attention' => $lease && $lease->ends_on <= today()->addDays(30)->toDateString()])>
                    {{ !$lease ? 'Đang trống' : ($lease->ends_on <= today()->addDays(30)->toDateString() ? 'Sắp hết hợp đồng' : 'Đang ở') }}
                </span>
                @if($lease)<span>{{ $lease->tenant }} · đến {{ $lease->ends_on }}</span>@endif
                <details class="wide">
                    <summary>Sổ tay phòng & an toàn</summary>
                    <form class="fields editor" method="post" action="{{ route('rentals.room.guide', $room->id) }}">
                        @csrf
                        <label>Tên Wi-Fi <input name="wifi_name" maxlength="100" value="{{ $room->wifi_name }}"></label>
                        <label>Mật khẩu Wi-Fi <input name="wifi_password" maxlength="150" value="{{ $room->wifi_password }}"></label>
                        <label>Người liên hệ khẩn cấp <input name="emergency_contact_name" maxlength="100" value="{{ $room->emergency_contact_name }}"></label>
                        <label>Số điện thoại khẩn cấp <input name="emergency_phone" maxlength="30" value="{{ $room->emergency_phone }}" placeholder="Ví dụ: 0901 234 567"></label>
                        <label class="wide">Hướng dẫn PCCC, lối thoát hiểm<textarea name="fire_safety_notes" maxlength="2000" rows="3">{{ $room->fire_safety_notes }}</textarea></label>
                        <label class="wide">Nội quy khu trọ<textarea name="house_rules" maxlength="3000" rows="3">{{ $room->house_rules }}</textarea></label>
                        <div><button>Lưu sổ tay</button></div>
                    </form>
                </details>
            </article>
        @empty
            <p class="wide">Chưa có phòng. Thêm phòng đầu tiên để lập hợp đồng và phiếu thu.</p>
        @endforelse
    </div>
    <form class="fields editor" method="post" action="{{ route('rentals.room') }}">
        @csrf
        <label>Khu hoặc tòa nhà <input name="building" value="{{ old('building') }}" placeholder="Ví dụ: Dãy A" maxlength="100" required></label>
        <label>Mã phòng <input name="code" value="{{ old('code') }}" placeholder="Ví dụ: P101" maxlength="50" required></label>
        <label>Tiền phòng mỗi tháng (₫) <input type="number" name="rent" value="{{ old('rent') }}" min="0" required></label>
        <label>Giá điện (₫/kWh) <input type="number" name="electricity_rate" value="{{ old('electricity_rate') }}" min="0" required></label>
        <label>Giá nước (₫/m³) <input type="number" name="water_rate" value="{{ old('water_rate') }}" min="0" required></label>
        <div><button class="primary">Thêm phòng</button></div>
    </form>
</section>
@endif
@if($section === 'leases')
<section class="panel operation-panel">
    <header><h2>Hợp đồng thuê</h2></header>
    @foreach($leases as $lease)
        <div class="summary"><strong>{{ $leaseNames[$lease->id] }}</strong><span>{{ $lease->starts_on }} – {{ $lease->ends_on }} · Cọc {{ number_format($lease->deposit, 0, ',', '.') }} ₫</span></div>
    @endforeach
    <form class="fields editor" method="post" action="{{ route('rentals.lease') }}">
        @csrf
        <label>Phòng <select name="room_id">@foreach($roomNames as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select></label>
        <label>Họ tên khách thuê <input name="tenant" maxlength="150" required></label>
        <label>Bắt đầu <input type="date" name="starts_on" required></label>
        <label>Kết thúc <input type="date" name="ends_on" required></label>
        <label>Tiền cọc (₫) <input type="number" name="deposit" min="0" value="0" required></label>
        <div><button class="primary">Lưu hợp đồng</button></div>
    </form>
</section>
@endif
@if($section === 'tenants')
<section class="panel operation-panel">
    <header><h2>Tài khoản người thuê</h2></header>
    @forelse($leases as $lease)
        <div class="summary"><div><strong>{{ $lease->tenant }}</strong><small>{{ $roomNames[$lease->room_id] }} · {{ $lease->starts_on }} – {{ $lease->ends_on }}</small></div>
            <span class="badge {{ $lease->tenant_email ? 'active' : '' }}">{{ $lease->tenant_email ? $lease->tenant_email : 'Chưa liên kết tài khoản' }}</span></div>
        <form class="search" method="post" action="{{ route('rentals.tenant.link', $lease->id) }}" data-confirm="Cấp cho tài khoản này quyền xem hợp đồng và phiếu thu của phòng?">
            @csrf
            <input type="email" name="email" aria-label="Email tài khoản người thuê" placeholder="Email tài khoản người thuê" value="{{ $lease->tenant_email }}" required>
            <button>{{ $lease->tenant_user_id ? 'Cập nhật liên kết' : 'Liên kết tài khoản' }}</button>
        </form>
    @empty
        <p class="empty">Chưa có hợp đồng để liên kết người thuê.</p>
    @endforelse
</section>
@endif
@if($section === 'invoices')
<section class="panel operation-panel">
    <header><h2>Phiếu thu và công nợ</h2></header>
    <form class="fields editor" method="post" action="{{ route('rentals.invoice') }}">
        @csrf
        <label>Hợp đồng <select name="lease_id">@foreach($leaseNames as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select></label>
        <label>Tháng thu <input type="month" name="period" value="{{ today()->format('Y-m') }}" required></label>
        <label>Hạn đóng <input type="date" name="due_on" required></label>
        <label>Điện tiêu thụ (kWh) <input type="number" name="electricity" min="0" value="0" required></label>
        <label>Nước tiêu thụ (m³) <input type="number" name="water" min="0" value="0" required></label>
        <label>Phí dịch vụ (₫) <input type="number" name="service_cost" min="0" value="0" required></label>
        <div><button class="primary">Lập phiếu thu</button></div>
    </form>
    @foreach($invoices as $invoice)
        <div class="summary">
            <div><strong>{{ $leaseNames[$invoice->lease_id] }}</strong>
                <small>Kỳ {{ substr($invoice->period, 0, 7) }} · Hạn {{ $invoice->due_on }}</small>
                <small>Phòng {{ number_format($invoice->rent) }} · Điện {{ number_format($invoice->electricity_cost) }} · Nước {{ number_format($invoice->water_cost) }} · Dịch vụ {{ number_format($invoice->service_cost) }} ₫</small>
            </div>
            <strong>{{ number_format($invoice->total, 0, ',', '.') }} ₫</strong>
            @if($invoice->paid_at)
                <span class="badge active">Đã thu</span>
            @else
                <form method="post" action="{{ route('rentals.paid', $invoice->id) }}">@csrf
                    <button>{{ $invoice->due_on < $today ? 'Quá hạn · Xác nhận đã thu' : 'Xác nhận đã thu' }}</button>
                </form>
            @endif
        </div>
    @endforeach
</section>
@endif
@if($section === 'maintenance')
<section class="panel operation-panel">
    <header><h2>Bảo trì phòng</h2><span>Chi phí đã ghi nhận tháng này: {{ number_format($maintenanceCost, 0, ',', '.') }} ₫</span></header>
    <form class="fields editor" method="post" action="{{ route('rentals.maintenance.schedule') }}">
        @csrf
        <label>Phòng <select name="room_id">@foreach($roomNames as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select></label>
        <label>Công việc <input name="description" maxlength="255" required></label>
        <label>Ngày dự kiến <input name="scheduled_on" type="date" required></label>
        <div><button>Lập lịch bảo trì</button></div>
    </form>
    @foreach($maintenance as $task)
        <div class="summary">
            <div><strong>{{ $task->description }}</strong><small>{{ $roomNames[$task->room_id] }} · {{ $task->scheduled_on }}</small></div>
            @if($task->completed_at)
                <span>Đã hoàn tất · {{ number_format($task->cost, 0, ',', '.') }} ₫</span>
            @else
                <form class="actions" method="post" action="{{ route('rentals.maintenance.finish', $task->id) }}">
                    @csrf
                    <label>Chi phí (₫) <input type="number" name="cost" min="0" max="1000000000" value="0" required></label>
                    <button>Hoàn tất</button>
                </form>
            @endif
        </div>
    @endforeach
</section>
@endif
@if($section === 'requests')
<section class="panel operation-panel">
    <header><h2>Yêu cầu gia hạn hoặc trả phòng</h2></header>
    @forelse($leaseRequests as $requestItem)
        <div class="summary">
            <div>
                <strong>{{ $requestItem->request_type === 'renew' ? 'Xin gia hạn' : 'Dự kiến trả phòng' }} · {{ $requestItem->building }} {{ $requestItem->code }}</strong>
                <small>{{ $requestItem->tenant }} · Ngày dự kiến {{ $requestItem->requested_date }} · {{ $requestItem->created_at }}</small>
                @if($requestItem->note)<p>{{ $requestItem->note }}</p>@endif
                @if($requestItem->owner_reply)<small>Phản hồi: {{ $requestItem->owner_reply }}</small>@endif
            </div>
            @if($requestItem->status === 'pending')
                <form class="actions" method="post" action="{{ route('rentals.lease-request.reply', $requestItem->id) }}">
                    @csrf
                    <input name="owner_reply" maxlength="1000" placeholder="Ghi chú cho người thuê">
                    <button name="status" value="accepted">Đồng ý</button>
                    <button name="status" value="declined">Từ chối</button>
                </form>
            @else
                <span class="badge {{ $requestItem->status === 'accepted' ? 'active' : '' }}">{{ $requestItem->status === 'accepted' ? 'Đã đồng ý' : 'Đã từ chối' }}</span>
            @endif
        </div>
    @empty
        <p class="empty">Chưa có yêu cầu gia hạn hoặc trả phòng.</p>
    @endforelse
</section>
@endif
@if($section === 'repairs')
<section class="panel operation-panel">
    <header><h2>Báo hỏng từ người thuê</h2></header>
    @forelse($repairs as $repair)
        <div class="summary">
            <div><strong>{{ $repair->title }}</strong><small>{{ $leaseNames[$repair->lease_id] }} · {{ $repair->created_at }}</small>
                <p>{{ $repair->description }}</p></div>
            <span>{{ ['submitted' => 'Mới gửi', 'accepted' => 'Đã tiếp nhận', 'scheduled' => 'Thợ đang đến', 'completed' => 'Đã sửa xong'][$repair->status] }}</span>
            @if($repair->status !== 'completed')
                <form method="post" action="{{ route('rentals.repair.advance', $repair->id) }}">
                    @csrf
                    <input type="hidden" name="status" value="{{ $repair->status }}">
                    <button>{{ ['submitted' => 'Tiếp nhận', 'accepted' => 'Báo thợ đang đến', 'scheduled' => 'Xác nhận đã sửa'][$repair->status] }}</button>
                </form>
            @endif
        </div>
    @empty
        <p class="empty">Chưa có yêu cầu sửa chữa.</p>
    @endforelse
    <div class="pagination">{{ $repairs->links() }}</div>
</section>
@endif
@if($section === 'community')
<section class="panel operation-panel">
    <header><h2>Tin cộng đồng trong các dãy trọ của bạn</h2></header>
    <p class="empty">Tin tìm người ở ghép và sang nhượng cần được duyệt trước khi cư dân khác nhìn thấy. Hãy kiểm tra nội dung và xác nhận thông tin giá trước khi đăng.</p>
    @forelse($communityPosts as $post)
        <article class="summary">
            <div>
                <strong>{{ $post->title }}</strong>
                <small>{{ $post->building }} · {{ $post->room_code }} · {{ $post->author_name }} · {{ $post->created_at }}</small>
                <p>{{ $post->body }}</p>
                @if($post->price !== null)<p>Giá tham khảo do người đăng nhập: {{ number_format($post->price, 0, ',', '.') }} ₫</p>@endif
                @if($post->moderation_note)<small>Ghi chú duyệt: {{ $post->moderation_note }}</small>@endif
            </div>
            <span class="badge {{ $post->status === 'active' ? 'active' : '' }}">{{ ['pending' => 'Chờ duyệt', 'active' => 'Đang hiển thị', 'rejected' => 'Đã từ chối', 'closed' => 'Đã đóng'][$post->status] ?? $post->status }}</span>
            @if($post->status === 'pending')
                <form method="post" action="{{ route('rentals.community.moderate', $post->id) }}">
                    @csrf
                    <label>Ghi chú (nếu từ chối)<input name="moderation_note" maxlength="500" placeholder="Thông tin cần bổ sung hoặc chỉnh sửa"></label>
                    <div class="admin-shortcuts">
                        <button name="status" value="active">Duyệt tin</button>
                        <button class="secondary" name="status" value="rejected">Từ chối</button>
                    </div>
                </form>
            @endif
        </article>
    @empty
        <p class="empty">Chưa có tin cộng đồng.</p>
    @endforelse
</section>
@endif
@endsection
