@extends('layouts.admin')
@section('title', 'Xác thực hai lớp')
@section('body')
<main class="login"><section class="login-form">
    <h1>Xác thực hai lớp</h1>
    @include('admin.errors')
    {{-- Gửi mã đến AdminSecurityController::verify() để xác minh hai lớp. --}}
    <form class="fields" method="post" action="{{ route('admin.challenge') }}">@csrf
        <label>Mã từ ứng dụng xác thực <input name="code" autocomplete="one-time-code" inputmode="numeric" pattern="[0-9]{6}" required></label>
        <button class="primary">Xác nhận</button>
    </form>
</section></main>
@endsection
