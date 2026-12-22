{{-- Create lịch bảo trì: biểu mẫu riêng theo nghiệp vụ. --}}
@extends('admin.shell')
@section('title', $title)
@section('content')
<p class="back-link"><a href="{{ route('rentals.section', ['section' => 'maintenance']) }}">← Quay lại danh sách</a></p>
<section class="panel operation-panel record-page"><header><h2>{{ $title }}</h2></header><div class="record-form">@include('admin.maintenance.form-fields')</div></section>
@endsection
