@extends('admin.shell')
@section('title', 'Kiểm định hóa đơn #' . $log->id)
@section('content')
<div class="overview-grid">
    {{-- Mở ảnh hóa đơn do RecordController::image() trả về. --}}
    <section class="panel operation-panel"><header><h2>Nội dung nhận được</h2></header>@if ($log->image_path)<a class="secondary" href="{{ route('record.ingestion.image', $log) }}">Xem ảnh hóa đơn</a>@endif<pre class="data-preview">{{ $log->input_preview ?? 'Chưa có dữ liệu gốc.' }}</pre></section>
    <section class="panel operation-panel"><header><h2>JSON do bộ bóc tách trả về</h2></header><pre class="data-preview">{{ $log->extracted_json ?? $log->error_message ?? 'Chưa có kết quả.' }}</pre></section>
</div>
@if ($log->status !== 'pending')
<section class="panel">
    <header><h2>Kết quả kiểm định</h2></header>
    {{-- Gửi POST đến RecordController::review() để lưu kiểm định. --}}
    <form class="fields editor" method="post" action="{{ route('record.ingestion.review', $log) }}">@csrf
        <label>Kết quả<select name="decision">
            <option value="approved" @selected(old('decision', $review?->decision) === 'approved')>Duyệt JSON</option>
            <option value="rejected" @selected(old('decision', $review?->decision) === 'rejected')>Yêu cầu xử lý lại</option>
        </select></label>
        <label class="wide">JSON đã kiểm định <textarea name="output" rows="6" maxlength="3500">{{ old('output', $review?->output ? json_encode($review->output, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : $log->extracted_json) }}</textarea></label>
        <label class="wide">Ghi chú <textarea name="note" required maxlength="700">{{ old('note', $review?->note) }}</textarea></label>
        <div class="wide"><button class="primary">Lưu kiểm định</button></div>
    </form>
</section>
@endif
@endsection
