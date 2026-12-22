{{-- Chi tiết: Yêu cầu hợp đồng. --}}
@extends('admin.shell')
@section('title', $title.' · Chi tiết')
@section('content')
<p class="back-link"><a href="{{ route('rentals.section', ['section' => 'requests']) }}">← Quay lại danh sách yêu cầu hợp đồng</a></p>
<section class="panel operation-panel record-page">
<header><div><span class="eyebrow">CHI TIẾT #{{ $record->id }}</span><h2>{{ $title }}</h2></div><div class="table-actions">@if($record->status === 'pending')<a class="button-link primary" href="{{ route('rentals.record.edit', ['type' => 'request', 'record' => $record->id]) }}">Phản hồi</a>@endif</div></header><div class="record-form">
@include('admin.lease-requests.detail-content')
</div></section>
@endsection
