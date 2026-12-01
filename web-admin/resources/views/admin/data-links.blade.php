@foreach ($sections as $item)
    @continue(!auth()->user()->isSuperAdmin() && !in_array($item, ['users', 'templates'], true))
    @php
        $catalog = config("admin.$item");
        $title = ($catalog ?? config("admin-data.$item"))['title'];
        $href = route($catalog ? 'catalog' : 'dataset', $item);
    @endphp
    @if (isset($tableCounts))
        {{-- Mở bảng quản trị tương ứng với mục menu. --}}
        <a class="directory-link" href="{{ $href }}"><span>{{ $title }}</span><strong>{{ number_format($tableCounts[$item], 0, ',', '.') }}</strong></a>
    @else
        {{-- Mở bảng quản trị tương ứng với mục menu. --}}
        <a href="{{ $href }}" @if(request()->route('section') === $item) aria-current="page" @endif>{{ $title }}</a>
    @endif
@endforeach
