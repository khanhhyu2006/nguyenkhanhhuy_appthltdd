{{-- Chi tiết: Hợp đồng thuê. --}}
@extends('admin.shell')
@section('title', $title.' · Chi tiết')
@section('content')
<p class="back-link"><a href="{{ route('rentals.section', ['section' => 'leases']) }}">← Quay lại danh sách hợp đồng thuê</a></p>
<section class="panel operation-panel record-page">
<header><div><span class="eyebrow">CHI TIẾT #{{ $record->id }}</span><h2>{{ $title }}</h2></div><div class="table-actions"><a class="button-link primary" href="{{ route('rentals.record.edit', ['type' => 'lease', 'record' => $record->id]) }}">Sửa</a><a class="button-link danger-link" href="{{ route('rentals.record.delete.confirm', ['type' => 'lease', 'record' => $record->id]) }}">Xóa</a></div></header><div class="record-form">
@include('admin.leases.detail-content')
</div></section>
@endsection
