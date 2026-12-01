<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ $branding->name }}</title>
    @if ($branding->logo_path)<link rel="icon" href="{{ asset($branding->logo_path) }}">@endif
    <link rel="stylesheet" href="{{ asset('admin.css') }}">
    @stack('styles')
    <script src="{{ asset('admin.js') }}" defer></script>
</head>
<body>
@yield('body')
</body>
</html>
