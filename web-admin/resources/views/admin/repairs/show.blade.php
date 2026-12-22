{{-- Chi tiết: Yêu cầu sửa chữa. --}}
@extends('admin.shell')
@section('title', $title.' · Chi tiết')
@section('content')
<p class="back-link"><a href="{{ route('rentals.section', ['section' => 'repairs']) }}">← Quay lại danh sách yêu cầu sửa chữa</a></p>
<section class="panel operation-panel record-page">
<header><div><span class="eyebrow">CHI TIẾT #{{ $record->id }}</span><h2>{{ $title }}</h2></div><div class="table-actions">@if($record->status !== 'completed')<a class="button-link primary" href="{{ route('rentals.record.edit', ['type' => 'repair', 'record' => $record->id]) }}">Cập nhật trạng thái</a>@endif</div></header><div class="record-form">
@include('admin.repairs.detail-content')
</div></section>
@endsection
