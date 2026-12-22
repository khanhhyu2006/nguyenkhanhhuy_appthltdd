{{-- Trường biểu mẫu riêng của Hợp đồng thuê. --}}
@php
    $roomLabel = fn ($room) => $room->building.' · '.$room->code;
    $leaseLabel = fn ($lease) => $roomLabel($lease->room).' · '.$lease->tenant;
@endphp
<h3>{{ $record ? 'Thông tin hợp đồng' : 'Tạo hợp đồng mới' }}</h3>
<p class="muted">Phòng đang có người thuê được đánh dấu và khóa chọn. Khi sửa hợp đồng hiện tại, phòng của chính hợp đồng đó vẫn được giữ lựa chọn.</p>
        <form class="fields editor" method="post" action="{{ $record ? route('rentals.lease.update', $record->id) : route('rentals.lease') }}" data-lease-term-form>@csrf @if($record) @method('PUT') @endif
            <label>Phòng<select name="room_id" required>
                @foreach($rooms as $room)
                    @php($occupiedByOtherLease = $room->currentLease && $room->currentLease->id !== $record?->id)
                    <option value="{{ $room->id }}"{{ $occupiedByOtherLease ? ' disabled' : '' }}{{ old('room_id', $record?->room_id ?? request()->query('room_id')) == $room->id ? ' selected' : '' }}>
                        {{ $roomLabel($room) }}{{ $occupiedByOtherLease ? ' · ĐÃ CÓ NGƯỜI THUÊ — '.$room->currentLease->tenant : ($room->currentLease ? ' · Phòng hiện tại của hợp đồng' : ' · Còn trống') }}
                    </option>
                @endforeach
            </select></label><label>Người đứng tên<input name="tenant" value="{{ old('tenant', $record?->tenant) }}" maxlength="150" required></label>
            <label>Ngày bắt đầu<input type="date" name="starts_on" value="{{ old('starts_on', $record?->starts_on?->format('Y-m-d') ?? (!$record ? today()->format('Y-m-d') : null)) }}" required></label>
            <label>Thời hạn hợp đồng<select name="term_months" data-lease-term>
                <option value="3" @selected(old('term_months', $record ? 'custom' : '3') === '3')>3 tháng</option>
                <option value="6" @selected(old('term_months', $record ? 'custom' : '3') === '6')>6 tháng</option>
                <option value="12" @selected(old('term_months', $record ? 'custom' : '3') === '12')>1 năm</option>
                <option value="custom" @selected(old('term_months', $record ? 'custom' : '3') === 'custom')>Tự chọn ngày kết thúc</option>
            </select></label>
            <label>Ngày kết thúc<input type="date" name="ends_on" data-lease-ends-on value="{{ old('ends_on', $record?->ends_on?->format('Y-m-d')) }}" required></label>
            <p class="muted wide" data-lease-term-hint>Chọn thời hạn để tự tính ngày kết thúc từ ngày bắt đầu. Ngày kết thúc là ngày cuối cùng của hợp đồng.</p>
            <label>Tiền cọc (₫)<input type="number" name="deposit" value="{{ old('deposit', $record?->deposit ?? 0) }}" min="0" required></label>
            <div class="wide invoice-preview">
                <h4>Quy tắc quản lý &amp; cấn trừ tiền cọc linh hoạt</h4>
                <label style="display:flex;align-items:center;gap:8px;font-weight:600;"><input type="hidden" name="allow_last_month_offset" value="0"><input type="checkbox" name="allow_last_month_offset" value="1" style="width:auto;" @checked((bool) old('allow_last_month_offset', $record?->allow_last_month_offset ?? true))> Cho phép cấn trừ tiền cọc vào tháng tiền nhà cuối cùng khi khách báo nghỉ trước hạn</label>
                <label>Số ngày cần báo nghỉ trước (mặc định 30 ngày)<input type="number" name="move_out_notice_days" value="{{ old('move_out_notice_days', $record?->move_out_notice_days ?? 30) }}" min="1" max="180"></label>
                <label style="display:flex;align-items:center;gap:8px;font-weight:600;"><input type="hidden" name="auto_offset_overdue" value="0"><input type="checkbox" name="auto_offset_overdue" value="1" style="width:auto;" @checked((bool) old('auto_offset_overdue', $record?->auto_offset_overdue ?? false))> Tự động trừ dần tiền cọc nếu khách trễ hạn thanh toán quá lâu</label>
                <label>Số ngày trễ hạn để tự động trừ cọc<input type="number" name="overdue_offset_days" value="{{ old('overdue_offset_days', $record?->overdue_offset_days ?? 10) }}" min="1" max="90"></label>
            </div>
            @if(!$record)
                <label>Gmail cấp tài khoản ứng dụng (tùy chọn)<input type="email" name="tenant_email" value="{{ old('tenant_email') }}" maxlength="191" placeholder="Chưa có tài khoản sẽ tự tạo mới"></label>
                <label>Mật khẩu app (để trống sẽ tự sinh)<input type="text" name="tenant_password" value="{{ old('tenant_password') }}" minlength="8" maxlength="100" placeholder="Tối thiểu 8 ký tự"></label>
            @endif
            <div><button class="primary">{{ $record ? 'Lưu hợp đồng' : 'Tạo hợp đồng' }}</button></div>
        </form>
        @if($record)
            <h3>Tài khoản người thuê chính</h3><p class="muted">Gmail hiện tại: {{ $record->tenantUser?->email ?? 'Chưa cấp tài khoản' }} · Nhập Gmail mới để chủ trọ tự tạo tài khoản ứng dụng và gắn vào hợp đồng.</p>
            <form class="fields editor" method="post" action="{{ route('rentals.tenant.link', $record->id) }}">@csrf
                <label>Gmail đăng nhập ứng dụng<input type="email" name="email" value="{{ old('email', $record->tenantUser?->email) }}" placeholder="nguoithue@gmail.com" maxlength="191" required></label>
                <label>Mật khẩu cấp mới (để trống sẽ tự sinh)<input type="text" name="password" minlength="8" maxlength="100" placeholder="Chỉ áp dụng khi tạo tài khoản mới"></label>
                <div><button class="primary">Tạo / liên kết tài khoản ứng dụng</button></div>
            </form>
            <h3>Thành viên ở ghép</h3>
            @forelse($record->members as $member)<div class="member-line"><span>{{ $member->full_name }} · {{ $member->email ?: 'Chưa có email' }} · vào {{ $member->joined_on?->format('Y-m-d') }}{{ $member->left_on ? ' · đã rời '.$member->left_on->format('Y-m-d') : '' }}</span>@if(!$member->left_on)<form method="post" action="{{ route('rentals.lease.member.leave', [$record->id, $member->id]) }}" data-confirm="Ghi nhận người này đã rời phòng?">@csrf<button class="secondary">Đánh dấu đã rời</button></form>@endif</div>
            @empty<p class="empty">Chưa có thành viên ở ghép.</p>@endforelse
            <p class="muted">Khi nhập Gmail cho người ở ghép chưa có tài khoản, hệ thống tự tạo tài khoản ứng dụng để đăng nhập ngay.</p>
            <form class="fields editor" method="post" action="{{ route('rentals.lease.member', $record->id) }}">@csrf
                <label>Họ tên<input name="full_name" value="{{ old('full_name') }}" maxlength="150" required></label>
                <label>Gmail cấp tài khoản ứng dụng<input type="email" name="email" value="{{ old('email') }}" maxlength="191" placeholder="Nhập Gmail để tạo/liên kết tài khoản"></label>
                <label>Mật khẩu app (để trống sẽ tự sinh)<input type="text" name="password" minlength="8" maxlength="100" placeholder="Tối thiểu 8 ký tự"></label>
                <label>Số điện thoại<input name="phone" value="{{ old('phone') }}" maxlength="30"></label>
                <label>Ngày vào ở<input type="date" name="joined_on" min="{{ $record->starts_on->format('Y-m-d') }}" max="{{ $record->ends_on->format('Y-m-d') }}" value="{{ old('joined_on', today()->max($record->starts_on)->min($record->ends_on)->format('Y-m-d')) }}" required></label>
                <div><button class="primary">Thêm thành viên &amp; cấp tài khoản</button></div>
            </form>
            <form method="post" action="{{ route('rentals.lease.delete', $record->id) }}" data-confirm="Xóa hợp đồng? Hợp đồng có hóa đơn hoặc hoạt động liên quan sẽ được giữ lại.">@csrf @method('DELETE')<button class="danger">Xóa hợp đồng</button></form>
        @endif
