@extends('admin.shell')
@section('title', $subscription->exists ? 'Sửa gói đăng ký' : 'Thêm gói đăng ký')
@section('content')
<section class="panel">
    {{-- Mở hồ sơ người dùng liên quan. --}}
    <header><h2>{{ $owner->full_name }}</h2><a href="{{ route('record.user', $owner) }}">Về hồ sơ</a></header>
    {{-- Dùng chung form cho tạo mới và chỉnh sửa. Bản ghi đã tồn tại gửi PATCH. --}}
    {{-- Gửi đến SubscriptionController::store() khi thêm gói hoặc update() khi sửa. --}}
    <form class="fields editor" method="post" action="{{ $subscription->exists ? route('subscription.update', $subscription) : route('subscription.store', $owner) }}">
        @csrf @if ($subscription->exists) @method('PATCH') @endif
        @include('components.subscription-fields')
        <div class="wide"><button class="primary">Lưu thông tin gói</button></div>
    </form>
</section>
@endsection
