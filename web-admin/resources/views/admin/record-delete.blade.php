@extends('admin.shell')
@section('title', $title)
@section('content')
<p class="back-link"><a href="{{ $back }}">← Quay lại chi tiết</a></p>
<section class="panel operation-panel record-page"><header><div><span class="eyebrow">XÁC NHẬN THAO TÁC</span><h2>{{ $title }}</h2></div></header>
    <div class="record-form"><p>Bản ghi #{{ $record->id }}: <strong>{{ $record->name ?? $record->description ?? $record->tenant ?? ($record->period?->format('Y-m') ?? 'Lịch bảo trì') }}</strong></p>
        @if($canDelete)
            <p>Thao tác này sẽ xóa bản ghi khỏi hệ thống. Hãy xác nhận nếu bạn chắc chắn.</p>
            <form method="post" action="{{ route($deleteRoute, $record->id) }}" class="row-actions">@csrf @method('DELETE')<button class="danger">Xác nhận xóa</button><a class="button-link" href="{{ $back }}">Hủy</a></form>
        @else
            <p class="delete-blocked">{{ $reason }}</p><a class="button-link" href="{{ $back }}">Quay lại</a>
        @endif
    </div>
</section>
@endsection
