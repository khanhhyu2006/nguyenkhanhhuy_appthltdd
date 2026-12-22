{{-- Chi tiết: Yêu cầu nhận hàng. --}}
@extends('admin.shell')
@section('title', $title.' · Chi tiết')
@section('content')
<p class="back-link"><a href="{{ route('rentals.section', ['section' => 'parcels']) }}">← Quay lại danh sách yêu cầu nhận hàng</a></p>
<section class="panel operation-panel record-page">
<header><div><span class="eyebrow">CHI TIẾT #{{ $record->id }}</span><h2>{{ $title }}</h2></div><div class="table-actions"></div></header><div class="record-form">
@include('admin.parcel-requests.detail-content')
</div></section>
@endsection
