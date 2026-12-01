@extends('admin.shell')
@section('title', ($record ? 'Chỉnh sửa ' : 'Thêm ') . mb_strtolower($config['title']))

@section('content')
<section class="panel edit-panel">
    {{-- Mở danh sách danh mục hiện tại. Form GET gửi từ khóa để lọc ngay trên danh sách. --}}
    <header><h2>{{ $record ? ($record->name ?? $record->currency_code) : 'Thông tin bản ghi' }}</h2><a href="{{ route('catalog', $section) }}">Về danh sách</a></header>
    {{-- Nút lưu gọi CatalogController::save() bằng POST khi tạo mới hoặc PATCH khi chỉnh sửa. --}}
    <form class="fields editor" method="post" enctype="multipart/form-data" action="{{ $record ? route('catalog.update', [$section, $record->id]) : route('catalog.save', $section) }}">
        @csrf
        @if ($record) @method('PATCH') @endif
        @foreach ($config['fields'] as $field => [$label, $type])
            @php
                $suggestion = match ($field) { 'name' => $suggestedName, 'slug' => \Illuminate\Support\Str::slug($suggestedName), default => '' };
                $value = $record?->{$field} ?? ($config['fields'][$field][2] ?? $suggestion);
                if ($type === 'datetime-local') {
                    $value = $value ? str_replace(' ', 'T', substr($value, 0, 16)) : now()->format('Y-m-d\TH:i');
                }
                $value = old($field, $value);
            @endphp
            @if ($type === 'plans')
                <div class="wide">
                    <label for="plans-json">{{ $label }}</label>
                    <div data-plan-list></div>
                    {{-- JavaScript thêm dòng gói cước ngay trong form. --}}
                    <button type="button" data-add-plan hidden>+ Thêm gói cước</button>
                    <textarea id="plans-json" name="{{ $field }}" rows="3" data-plan-source>{{ $value }}</textarea>
                </div>
            @else
                <label @class(['wide' => $type === 'textarea'])>{{ $label }}
                    @if ($type === 'category' || $type === 'status')
                        <select name="{{ $field }}" required>
                            <option value="">Chọn {{ mb_strtolower($label) }}</option>
                            @foreach ($type === 'category' ? $categories : [1 => 'Đang mở', 0 => 'Đã ẩn'] as $key => $option)
                                <option value="{{ $key }}" @selected((string) $value === (string) $key)>{{ $option }}</option>
                            @endforeach
                        </select>
                    @elseif ($type === 'logo')
                        <span class="service-name"><x-service-logo :name="$record?->name ?? 'Logo'" :logo="is_string($value) ? $value : null" />Ảnh hiện tại</span>
                        <input name="{{ $field }}" value="{{ $value }}" maxlength="500" placeholder="https://… hoặc logos/spotify.svg">
                    @elseif ($type === 'textarea')
                        <textarea name="{{ $field }}" rows="3">{{ $value }}</textarea>
                    @else
                        <input name="{{ $field }}" value="{{ $value }}" type="{{ $type === 'decimal' ? 'number' : $type }}"
                            @if ($type === 'decimal') step="0.0001" min="0.0001" @endif @if ($type !== 'url') required @endif>
                    @endif
                </label>
            @endif
            @error($field)<p class="field-error wide">{{ $message }}</p>@enderror
        @endforeach
        @if ($section === 'templates')
            <label class="wide">Tải ảnh logo <input type="file" name="logo_file" accept="image/png,image/jpeg,image/webp"></label>
            @error('logo_file')<p class="field-error wide">{{ $message }}</p>@enderror
        @endif
        {{-- Mở danh sách danh mục hiện tại. Form GET gửi từ khóa để lọc ngay trên danh sách. --}}
        <div class="wide"><button class="primary">{{ $record ? 'Lưu thay đổi' : 'Tạo bản ghi' }}</button> <a class="secondary" href="{{ route('catalog', $section) }}">Hủy</a></div>
    </form>
</section>
@endsection
