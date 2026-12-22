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
                Vai trò trong phòng
                <select name="role_type" required>
                    <option value="primary" @selected(old('role_type', $record->role_type) === 'primary')>Người thuê chính</option>
                    <option value="roommate" @selected(old('role_type', $record->role_type) === 'roommate')>Người ở ghép</option>
                </select>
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
        <div class="row-actions">
            <button class="primary" type="submit">Lưu thay đổi</button>
            <a class="button-link" href="{{ route('rentals.residents.index') }}">Hủy</a>
        </div>
    </form>
</section>
@endsection
