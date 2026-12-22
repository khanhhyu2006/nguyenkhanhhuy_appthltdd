{{-- Chi tiết: Phiếu thu. --}}
@extends('admin.shell')
@section('title', $title.' · Chi tiết')
@section('content')
<p class="back-link"><a href="{{ route('rentals.section', ['section' => 'invoices']) }}">← Quay lại danh sách phiếu thu</a></p>
<section class="panel operation-panel record-page">
<header><div><span class="eyebrow">CHI TIẾT #{{ $record->id }}</span><h2>{{ $title }}</h2></div><div class="table-actions"><a class="button-link" href="{{ route('rentals.invoice.print', $record->id) }}" target="_blank" rel="noopener">In phiếu</a>@if(!$record->paid_at)<a class="button-link primary" href="{{ route('rentals.record.edit', ['type' => 'invoice', 'record' => $record->id]) }}">Sửa</a>@endif<a class="button-link danger-link" href="{{ route('rentals.record.delete.confirm', ['type' => 'invoice', 'record' => $record->id]) }}">Xóa</a></div></header><div class="record-form">
@include('admin.invoices.detail-content')
</div></section>
@endsection
