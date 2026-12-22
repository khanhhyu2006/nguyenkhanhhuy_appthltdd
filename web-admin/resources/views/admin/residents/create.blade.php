{{-- Trang thêm mới hồ sơ CCCD & khai báo tạm trú. --}}
@extends('admin.shell')
@section('title', 'Thêm hồ sơ CCCD & Tạm trú')
@section('content')
<p class="back-link"><a href="{{ route('rentals.residents.index') }}">← Quay lại danh sách CCCD & Tạm trú</a></p>

<section class="panel operation-panel record-page">
    <header>
        <div>
            <span class="eyebrow">THÊM HỒ SƠ CƯ DÂN</span>
            <h2>Đăng ký CCCD & theo dõi tạm trú</h2>
        </div>
    </header>
    <form class="record-form" method="post" action="{{ route('rentals.residents.store') }}">
        @csrf
        <div class="fields editor" style="padding:0;">
            <label>
                Hợp đồng / phòng
                <select name="lease_id" required>
                    @foreach($leases as $lease)
                        <option value="{{ $lease->id }}" @selected((int) old('lease_id') === (int) $lease->id)>
                            {{ $lease->room->building }} · {{ $lease->room->code }} · {{ $lease->tenant }}
                        </option>
                    @endforeach
                </select>
            </label>
            <label>
                Họ và tên cư dân
                <input name="full_name" maxlength="120" value="{{ old('full_name') }}" placeholder="Ví dụ: Nguyễn Minh Anh" required>
            </label>
            <label>
                Vai trò trong phòng
                <select name="role_type" required>
                    <option value="primary" @selected(old('role_type') === 'primary')>Người thuê chính</option>
                    <option value="roommate" @selected(old('role_type') === 'roommate')>Người ở ghép</option>
                </select>
            </label>
            <label>
                Số điện thoại
                <input name="phone" maxlength="30" value="{{ old('phone') }}" placeholder="09xxxxxxxx">
            </label>
            <label>
                Số CCCD / CMND
                <input name="cccd_number" maxlength="30" value="{{ old('cccd_number') }}" placeholder="12 chữ số CCCD" required>
            </label>
            <label>
                Ngày cấp CCCD
                <input type="date" name="cccd_issued_on" value="{{ old('cccd_issued_on') }}">
            </label>
            <label>
                Nơi cấp CCCD
                <input name="cccd_issued_place" maxlength="150" value="{{ old('cccd_issued_place') }}" placeholder="Cục CS QLHC về TTXH">
            </label>
            <label>
                Trạng thái tạm trú
                <select name="residence_status" required>
                    <option value="pending" @selected(old('residence_status', 'pending') === 'pending')>Chờ khai báo</option>
                    <option value="declared" @selected(old('residence_status') === 'declared')>Đã khai báo</option>
                    <option value="expired" @selected(old('residence_status') === 'expired')>Hết hạn</option>
                </select>
            </label>
            <label>
                Ngày hết hạn tạm trú
                <input type="date" name="residence_expires_on" value="{{ old('residence_expires_on') }}">
            </label>
            <label class="wide">
                Ghi chú
                <input name="note" maxlength="500" value="{{ old('note') }}" placeholder="Ví dụ: Đã nộp bản sao công chứng, hẹn khai báo VNeID...">
            </label>
        </div>
        <div class="row-actions">
            <button class="primary" type="submit">Lưu hồ sơ CCCD</button>
            <a class="button-link" href="{{ route('rentals.residents.index') }}">Hủy</a>
        </div>
    </form>
</section>
@endsection
