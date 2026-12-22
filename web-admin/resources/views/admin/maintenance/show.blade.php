{{-- Chi tiết: Lịch bảo trì. --}}
@extends('admin.shell')
@section('title', $title.' · Chi tiết')
@section('content')
<p class="back-link"><a href="{{ route('rentals.section', ['section' => 'maintenance']) }}">← Quay lại danh sách lịch bảo trì</a></p>
<section class="panel operation-panel record-page">
<header><div><span class="eyebrow">CHI TIẾT #{{ $record->id }}</span><h2>{{ $title }}</h2></div><div class="table-actions">@if(!$record->completed_at)<a class="button-link primary" href="{{ route('rentals.record.edit', ['type' => 'maintenance', 'record' => $record->id]) }}">Sửa</a>@endif<a class="button-link danger-link" href="{{ route('rentals.record.delete.confirm', ['type' => 'maintenance', 'record' => $record->id]) }}">Xóa</a></div></header><div class="record-form">
@include('admin.maintenance.detail-content')
</div></section>
@endsection
