{{-- Create phòng trọ: biểu mẫu riêng theo nghiệp vụ. --}}
@extends('admin.shell')
@section('title', $title)
@section('content')
<p class="back-link"><a href="{{ route('rentals.section', ['section' => 'rooms']) }}">← Quay lại danh sách</a></p>
<section class="panel operation-panel record-page"><header><h2>{{ $title }}</h2></header><div class="record-form">@include('admin.rooms.form-fields')</div></section>
@endsection
