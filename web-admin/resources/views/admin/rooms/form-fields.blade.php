{{-- Trường biểu mẫu riêng của Phòng trọ. --}}
@php
    $roomLabel = fn ($room) => $room->building.' · '.$room->code;
    $leaseLabel = fn ($lease) => $roomLabel($lease->room).' · '.$lease->tenant;
@endphp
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
