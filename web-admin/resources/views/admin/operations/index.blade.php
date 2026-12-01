@extends('admin.shell')
@section('title', 'Vận hành')
@section('content')
<div class="page-actions"><a class="primary" href="{{ route('dataset', ['section' => 'subscriptions', 'filter' => 'pending']) }}">Gói đăng ký chờ duyệt</a></div>
<div class="overview-grid">
    <section class="panel operation-panel"><header><h2>Gói đến hạn trong 7 ngày</h2></header>
        @forelse ($renewals as $row)
            {{-- Mở trang Chi tiết gói theo ID. --}}
            <div class="summary"><a href="{{ route('record.subscription', $row) }}">{{ $row->service_name }}</a><span>{{ $row->owner?->full_name ?? '—' }} · {{ $row->daysUntilRenewal() === 0 ? 'Đến hạn hôm nay' : 'Còn '.$row->daysUntilRenewal().' ngày' }}</span></div>
        @empty <p class="empty">Chưa có kỳ gia hạn sắp tới.</p> @endforelse
    </section>
    <section class="panel operation-panel"><header><h2>Yêu cầu hỗ trợ đang mở</h2></header>
        @forelse ($cases as $case)
            {{-- Mở hồ sơ người dùng liên quan. --}}
            <div class="summary"><a href="{{ route('record.user', $case->user_id) }}">{{ $case->subject }}</a></div>
        @empty <p class="empty">Không có yêu cầu đang mở.</p> @endforelse
    </section>
    <section class="panel operation-panel"><header><h2>Dịch vụ người dùng tự nhập</h2></header>
        @forelse ($candidates as $row)
            {{-- Mở biểu mẫu thêm bản ghi. Nút Tạo mẫu điền sẵn tên dịch vụ. --}}
            <div class="summary"><span>{{ $row->service_name }} · {{ $row->total }} gói</span><a href="{{ route('catalog.create', ['section' => 'templates', 'name' => $row->service_name]) }}">Tạo mẫu</a></div>
        @empty <p class="empty">Không có dịch vụ cần thêm vào kho mẫu.</p> @endforelse
    </section>
    {{-- Gọi OperationsController::export() để tải bản sao JSON. --}}
    <section class="panel operation-panel"><header><h2>Sao lưu cấu hình</h2><a href="{{ route('operations.export') }}">Tải JSON</a></header>
        {{-- Sau xác nhận, gửi tệp JSON đến OperationsController::import(). --}}
        <form class="fields editor" method="post" action="{{ route('operations.import') }}" enctype="multipart/form-data" data-confirm="Cập nhật cấu hình theo mã bản ghi trong tệp?">@csrf
            <label class="wide">Tệp JSON <input type="file" name="backup" accept=".json,application/json" required></label>
            <div class="wide"><button>Nhập cấu hình</button></div>
        </form>
    </section>
</div>
{{-- Biểu mẫu này tạo cảnh báo cho khách đang theo dõi dịch vụ đã chọn. --}}
<section class="panel operation-panel"><header><h2>Cảnh báo tăng giá</h2></header>
    {{-- Gửi POST đến OperationsController::alert() để lưu cảnh báo cho khách phù hợp. --}}
    <form class="fields editor" method="post" action="{{ route('operations.alert') }}">@csrf
        <label>Mẫu dịch vụ<select name="template_id" required><option value="">Chọn dịch vụ</option>
            @foreach ($templates as $template)<option value="{{ $template->id }}" @selected((string) old('template_id') === (string) $template->id)>{{ $template->name }}</option>@endforeach
        </select></label>
        <label>Gói cước bị tăng giá <input name="plan_name" value="{{ old('plan_name') }}" maxlength="255" placeholder="Ví dụ: Family">
            <small>Nhập đúng tên gói cước. Để trống nếu toàn bộ gói của dịch vụ đều tăng giá.</small>
        </label>
        <label>Tiêu đề <input name="title" value="{{ old('title') }}" maxlength="120" required></label>
        <label class="wide">Nội dung <textarea name="body" maxlength="1000" placeholder="Để trống để dùng mẫu cảnh báo tăng giá">{{ old('body') }}</textarea></label>
        <div class="wide"><button class="primary">Lưu cảnh báo cho người đăng ký</button></div>
    </form>
</section>
<section class="panel operation-panel"><header><h2>Mẫu thông báo</h2></header>
    {{-- Gửi POST đến OperationsController::messages() để lưu mẫu thông báo. --}}
    <form class="fields editor" method="post" action="{{ route('operations.messages') }}">@csrf
        <label>Nhắc gia hạn <textarea name="renewal" maxlength="500" required>{{ old('renewal', $messages['renewal'] ?? 'Gói {service_name} còn {days_left} ngày. Chi phí {amount}.') }}</textarea></label>
        <label>Hết dùng thử <textarea name="trial" maxlength="500" required>{{ old('trial', $messages['trial'] ?? 'Gói {service_name} còn {days_left} ngày dùng thử.') }}</textarea></label>
        <label>Cảnh báo tăng giá <textarea name="price" maxlength="500" required>{{ old('price', $messages['price'] ?? 'Kiểm tra mức giá mới của {service_name}.') }}</textarea></label>
        <label>Nhắc đóng tiền nhóm <textarea name="split" maxlength="500" required>{{ old('split', $messages['split'] ?? 'Khoản chia của {service_name}: {amount}.') }}</textarea></label>
        <div class="wide"><button>Lưu mẫu</button></div>
    </form>
</section>
<section class="panel operation-panel"><header><h2>Mẹo tiết kiệm</h2></header>
    @foreach ($tips->prepend(null) as $tip)
        {{-- Gửi POST đến OperationsController::saveTip() để thêm hoặc sửa mẹo. --}}
        <form class="fields editor" method="post" action="{{ route('operations.tip', $tip ? ['tip' => $tip->id] : []) }}">@csrf
            <label>Tiêu đề <input name="title" value="{{ $tip?->title }}" maxlength="120" required></label>
            <label>Vị trí <select name="placement">@foreach (['dashboard'=>'Tổng quan','analytics'=>'Phân tích','both'=>'Cả hai'] as $key=>$label)
                <option value="{{ $key }}" @selected($tip?->placement === $key)>{{ $label }}</option>@endforeach</select></label>
            <label class="wide">Nội dung <textarea name="body" maxlength="750" required>{{ $tip?->body }}</textarea></label>
            <label class="check-label"><input type="checkbox" name="published" value="1" @checked($tip?->published)> Bật hiển thị</label>
            <div><button>{{ $tip ? 'Lưu thay đổi' : 'Thêm mẹo' }}</button></div>
        </form>
    @endforeach
</section>
<section class="panel operation-panel"><header><h2>Thông báo đã ghi nhận</h2></header>
    @forelse ($notices as $notice)
        {{-- Mở đường dẫn bên ngoài trong tab mới. Mở hồ sơ người dùng liên quan. --}}
        <div class="summary"><a href="{{ route('record.user', $notice->user_id) }}">{{ $notice->title }}</a><span>{{ $notice->body }}</span>@if ($notice->action_url)<a href="{{ $notice->action_url }}" target="_blank" rel="noopener noreferrer">Trang hủy</a>@endif</div>
    @empty <p class="empty">Chưa có thông báo.</p> @endforelse
</section>
<section class="panel"><header><h2>Nhật ký thao tác</h2></header>
    @forelse ($audits as $audit)
        <div class="summary"><span>{{ $audit->action }} · {{ $audit->target }}</span><small>Quản trị #{{ $audit->actor_id }} · {{ $audit->created_at }}</small></div>
    @empty <p class="empty">Chưa có thao tác.</p> @endforelse
    {{ $audits->links('admin.pagination', ['rows' => $audits]) }}
</section>
@endsection
