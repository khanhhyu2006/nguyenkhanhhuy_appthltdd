@extends('admin.shell')
@section('title', $config['title'])

@php
    $labels = [
        'role' => ['admin' => 'Quản trị', 'user' => 'Người dùng'],
        'active' => ['1' => 'Đang hoạt động', '0' => 'Đã vô hiệu hóa'],
        'locked' => ['1' => 'Đang khóa', '0' => 'Đang mở'],
        'trial' => ['1' => 'Dùng thử', '0' => '—'],
        'hike' => ['1' => 'Tăng giá', '0' => '—'],
        'type' => ['card' => 'Thẻ', 'bank' => 'Ngân hàng', 'ewallet' => 'Ví điện tử'],
        'cycle' => ['weekly' => 'Hằng tuần', 'monthly' => 'Hằng tháng', 'quarterly' => 'Hằng quý', 'yearly' => 'Hằng năm', 'custom' => 'Tùy chỉnh'],
        'mode' => ['equal' => 'Chia đều', 'custom' => 'Tùy chỉnh'],
        'source' => ['manual' => 'Thủ công', 'ai_text' => 'AI văn bản', 'ai_ocr' => 'AI OCR', 'email_text' => 'Văn bản email', 'email_forward' => 'Email chuyển tiếp', 'receipt_image' => 'Ảnh hóa đơn', 'receipt_ocr' => 'Ảnh hóa đơn'],
        'status' => $config['filter'][1],
    ];
    $badges = ['role', 'active', 'locked', 'trial', 'hike', 'status'];
@endphp

@php
    $detailRoute = ['users' => 'record.user', 'subscriptions' => 'record.subscription', 'ingestion-logs' => 'record.ingestion'][$section] ?? null;
    $hasAction = $detailRoute || $section === 'group-splits';
@endphp

@section('content')
<p class="muted dataset-description">{{ $config['description'] }}</p>
<section class="panel">
    <header><h2>Danh sách</h2><span class="record-count">{{ number_format($rows->total(), 0, ',', '.') }} bản ghi</span></header>
    {{-- Lọc hoặc mở lại bảng dữ liệu đang xem. --}}
    <form class="search dataset-search" method="get" action="{{ route('dataset', $section) }}">
        <input name="q" type="search" aria-label="Tìm bản ghi" placeholder="Tìm bản ghi" value="{{ $search }}" maxlength="160">
        <select name="filter" aria-label="Bộ lọc">
            <option value="">Tất cả</option>
            @foreach ($config['filter'][1] as $key => $label)
                <option value="{{ $key }}" @selected($filter === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <button>Lọc dữ liệu</button>
        {{-- Lọc hoặc mở lại bảng dữ liệu đang xem. --}}
        @if ($search !== '' || $filter !== '') <a href="{{ route('dataset', $section) }}">Xóa lọc</a> @endif
    </form>
    <div class="table-wrap" tabindex="0" aria-label="Bảng {{ $config['title'] }}" role="region">
        <table>
            <thead><tr>@foreach ($config['columns'] as [$label]) <th scope="col">{{ $label }}</th> @endforeach @if ($hasAction)<th scope="col">Thao tác</th>@endif</tr></thead>
            <tbody>
            @forelse ($rows as $row)
                <tr>
                @foreach (array_keys($config['columns']) as $field)
                    @php
                        $raw = $row->{$field};
                        $string = (string) $raw;
                        $value = match (true) {
                            $field === 'reminder_days' && $raw === null => 'Tắt',
                            $raw === null || $raw === '' => '—',
                            isset($labels[$field][$string]) => $labels[$field][$string],
                            $field === 'amount_vnd' => number_format($raw, 0, ',', '.').' ₫',
                            in_array($field, ['amount', 'previous'], true) => rtrim(rtrim(number_format($raw, 4, ',', '.'), '0'), ','),
                            $field === 'ending' => '•••• '.$raw,
                            in_array($field, ['started', 'due', 'created', 'paid_at'], true) => \Illuminate\Support\Carbon::parse($raw)->format(in_array($field, ['started', 'due'], true) ? 'd/m/Y' : 'd/m/Y H:i'),
                            default => $raw,
                        };
                        $positive = ($field === 'active' && $string === '1') || ($field === 'locked' && $string === '0')
                            || ($field === 'status' && in_array($string, ['active', 'paid', 'processed'], true));
                        $warning = ($field === 'trial' && $string === '1') || ($field === 'status' && in_array($string, ['pending', 'unpaid'], true));
                        $inactive = ($field === 'active' && $string === '0') || ($field === 'status' && in_array($string, ['paused', 'cancelled'], true));
                        $attention = ($field === 'hike' && $string === '1') || ($field === 'locked' && $string === '1')
                            || ($field === 'status' && in_array($string, ['failed', 'expired'], true));
                    @endphp
                    <td>@if (in_array($field, $badges, true) && $value !== '—')
                        <span @class(['badge', 'active' => $positive, 'attention' => $attention, 'warning' => $warning, 'inactive' => $inactive])>{{ $value }}</span>
                    @elseif ($section === 'subscriptions' && $field === 'service')
                        <span class="service-name"><x-service-logo :name="$value" :logo="$row->logo_url" />{{ $value }}</span>
                    @else {{ $value }} @endif</td>
                @endforeach
                @if ($hasAction)
                    {{-- Chi tiết mở hồ sơ khách, gói hoặc nhật ký theo loại bảng. --}}
                    <td>@if ($detailRoute)<a href="{{ route($detailRoute, $row->id) }}">Chi tiết</a>
                    {{-- Gửi POST đến RecordController::paid() để xác nhận đã đóng. --}}
                    @elseif ($row->status === 'unpaid')<form method="post" action="{{ route('record.split.paid', $row->id) }}">@csrf<button>Xác nhận đã đóng</button></form>
                    @else Đã đóng @endif</td>
                @endif
                </tr>
            @empty
                <tr><td class="empty" colspan="{{ count($config['columns']) + (int) $hasAction }}">Không có bản ghi phù hợp.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('admin.pagination')
</section>
@endsection
