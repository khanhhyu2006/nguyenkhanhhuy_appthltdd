@extends('admin.shell')
@section('title', $config['title'])

@section('content')
<div class="page-actions"><a class="primary" href="{{ route('catalog.create', $section) }}">+ Thêm mới</a></div>
<section class="panel">
    <form class="search" method="get" action="{{ route('catalog', $section) }}">
        <input name="q" type="search" aria-label="Tìm theo tên hoặc mã" placeholder="Tìm theo tên hoặc mã" value="{{ $search }}">
        <button>Tìm kiếm</button>
        @if ($search !== '') <a href="{{ route('catalog', $section) }}">Xóa lọc</a> @endif
    </form>
    <div class="table-wrap">
        <table>
            <thead><tr>@foreach ($config['columns'] as $label)<th scope="col">{{ $label }}</th>@endforeach<th scope="col">Thao tác</th></tr></thead>
            <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach (array_keys($config['columns']) as $field)
                        <td>
                        @if ($field === 'is_active') <span @class(['badge', 'active' => $row->is_active])>{{ $row->is_active ? 'Đang mở' : 'Đã ẩn' }}</span>
                        @elseif ($field === 'category_id') {{ $categories[$row->category_id] ?? '—' }}
                        @elseif ($section === 'templates' && $field === 'name')
                            <span class="service-name"><x-service-logo :name="$row->name" :logo="$row->logo_url" />{{ $row->name }}</span>
                        @else {{ $row->{$field} }}
                        @endif
                        </td>
                    @endforeach
                    <td><div class="actions">
                        <a href="{{ route('catalog.edit', [$section, $row->id]) }}">Sửa</a>
                        <form method="post" action="{{ route('catalog.delete', [$section, $row->id]) }}" data-confirm>
                            @csrf @method('DELETE')<button class="danger">Xóa</button>
                        </form>
                    </div></td>
                </tr>
            @empty
                <tr><td class="empty" colspan="{{ count($config['columns']) + 1 }}">Không có bản ghi.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('admin.pagination')
</section>
@endsection
