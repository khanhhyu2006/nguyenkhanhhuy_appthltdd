{{-- Cập nhật người thuê: biểu mẫu riêng theo nghiệp vụ. --}}
@extends('admin.shell')
@section('title', $title)
@section('content')
<p class="back-link"><a href="{{ route('rentals.record.show', ['type' => 'tenant', 'record' => $record->id]) }}">← Quay lại chi tiết</a></p>
<section class="panel operation-panel record-page"><header><h2>{{ $title }}</h2></header><div class="record-form">@include('admin.tenants.form-fields')</div></section>
@endsection
