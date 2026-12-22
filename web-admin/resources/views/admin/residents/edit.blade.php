{{-- Trang chỉnh sửa hồ sơ CCCD & trạng thái khai báo tạm trú. --}}
@extends('admin.shell')
@section('title', 'Cập nhật CCCD & Tạm trú')
@section('content')
<p class="back-link"><a href="{{ route('rentals.residents.index') }}">← Quay lại danh sách CCCD & Tạm trú</a></p>

<section class="panel operation-panel record-page">
    <header>
        <div>
            <span class="eyebrow">CẬP NHẬT HỒ SƠ #{{ $record->id }}</span>
            <h2>{{ $record->full_name }} · {{ $record->lease->room->building }} · {{ $record->lease->room->code }}</h2>
        </div>
        <a class="button-link danger-link" href="{{ route('rentals.residents.delete.confirm', $record->id) }}">Xóa hồ sơ</a>
    </header>
    <form class="record-form" method="post" action="{{ route('rentals.residents.update', $record->id) }}">
        @csrf
        @method('PUT')
        <div class="fields editor" style="padding:0;">
            <label>
                Họ và tên cư dân
                <input name="full_name" maxlength="120" value="{{ old('full_name', $record->full_name) }}" required>
            </label>
            <label>
                Ngày sinh
                <input type="date" name="date_of_birth" value="{{ old('date_of_birth', $record->date_of_birth?->format('Y-m-d')) }}">
            </label>
            <label>
                Giới tính
                <select name="gender">
                    <option value="">Chưa chọn</option>
                    <option value="male" @selected(old('gender', $record->gender) === 'male')>Nam</option>
                    <option value="female" @selected(old('gender', $record->gender) === 'female')>Nữ</option>
                    <option value="other" @selected(old('gender', $record->gender) === 'other')>Khác</option>
                </select>
            </label>
            <label>
                Vai trò trong phòng
                <select name="role_type" required>
                    <option value="primary" @selected(old('role_type', $record->role_type) === 'primary')>Người thuê chính</option>
                    <option value="roommate" @selected(old('role_type', $record->role_type) === 'roommate')>Người ở ghép</option>
                </select>
            </label>
            <label class="wide">
                Địa chỉ thường trú
                <input name="permanent_address" maxlength="500" value="{{ old('permanent_address', $record->permanent_address) }}">
            </label>
            <label>
                Số điện thoại
                <input name="phone" maxlength="30" value="{{ old('phone', $record->phone) }}">
            </label>
            <label>
                Số CCCD / CMND
                <input name="cccd_number" maxlength="30" value="{{ old('cccd_number', $record->cccd_number) }}" required>
            </label>
            <label>
                Ngày cấp CCCD
                <input type="date" name="cccd_issued_on" value="{{ old('cccd_issued_on', $record->cccd_issued_on?->format('Y-m-d')) }}">
            </label>
            <label>
                Nơi cấp CCCD
                <input name="cccd_issued_place" maxlength="150" value="{{ old('cccd_issued_place', $record->cccd_issued_place) }}">
            </label>
            <label>
                Trạng thái tạm trú
                <select name="residence_status" required>
                    <option value="pending" @selected(old('residence_status', $record->residence_status) === 'pending')>Chờ khai báo</option>
                    <option value="declared" @selected(old('residence_status', $record->residence_status) === 'declared')>Đã khai báo</option>
                    <option value="expired" @selected(old('residence_status', $record->residence_status) === 'expired')>Hết hạn</option>
                </select>
            </label>
            <label>
                Ngày hết hạn tạm trú
                <input type="date" name="residence_expires_on" value="{{ old('residence_expires_on', $record->residence_expires_on?->format('Y-m-d')) }}">
            </label>
            <label class="wide">
                Ghi chú
                <input name="note" maxlength="500" value="{{ old('note', $record->note) }}">
            </label>
        </div>

        <div style="margin-top:20px;padding:16px;border:1px solid var(--border, #dbe4ee);border-radius:12px;background:#f8fafc;">
            <h3 style="margin:0 0 8px;font-size:15px;">Ảnh CCCD đối chiếu (Mặt trước &amp; Mặt sau)</h3>
            <p class="muted" style="margin:0 0 12px;font-size:13px;">Ảnh được lưu riêng tư để chủ trọ đối chiếu thông tin khi thực hiện khai báo tạm trú. Bấm vào ảnh để xem kích thước gốc.</p>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:16px;">
                <div>
                    <strong style="display:block;margin-bottom:6px;font-size:13px;">Mặt trước CCCD</strong>
                    @if($record->cccd_front_path)
                        <a href="{{ route('rentals.residents.cccd', ['profile' => $record->id, 'side' => 'front']) }}" target="_blank" rel="noopener">
                            <img src="{{ route('rentals.residents.cccd', ['profile' => $record->id, 'side' => 'front']) }}" alt="Ảnh CCCD mặt trước" style="width:100%;max-height:220px;object-fit:contain;border-radius:10px;border:1px solid #cbd5e1;background:#fff;">
                        </a>
                    @else
                        <div class="empty" style="padding:24px;border:1px dashed #cbd5e1;border-radius:10px;background:#fff;">Người thuê chưa đính kèm mặt trước.</div>
                    @endif
                </div>
                <div>
                    <strong style="display:block;margin-bottom:6px;font-size:13px;">Mặt sau CCCD</strong>
                    @if($record->cccd_back_path)
                        <a href="{{ route('rentals.residents.cccd', ['profile' => $record->id, 'side' => 'back']) }}" target="_blank" rel="noopener">
                            <img src="{{ route('rentals.residents.cccd', ['profile' => $record->id, 'side' => 'back']) }}" alt="Ảnh CCCD mặt sau" style="width:100%;max-height:220px;object-fit:contain;border-radius:10px;border:1px solid #cbd5e1;background:#fff;">
                        </a>
                    @else
                        <div class="empty" style="padding:24px;border:1px dashed #cbd5e1;border-radius:10px;background:#fff;">Người thuê chưa đính kèm mặt sau.</div>
                    @endif
                </div>
            </div>
        </div>

        <div class="row-actions" style="margin-top:16px;">
            <button class="primary" type="submit">Lưu thay đổi</button>
            <a class="button-link" href="{{ route('rentals.residents.index') }}">Hủy</a>
        </div>
    </form>
</section>
@endsection
