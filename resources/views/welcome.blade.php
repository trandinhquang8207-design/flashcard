<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <!-- Tiêu đề từng trang -->
    <title>@yield('title', 'IT Flashcards')</title>

    <!-- nạp tài nguyên css và js -->
    @vite([
        'resources/css/app.css',
        'resources/js/app.js'])
    <!-- bổ sung CSS, JS riêng của từng trang -->
    @stack('styles')
</head>
<body class="@yield('body-class')">
    @yield('body')
    @stack('scripts')
    
</body>
</html>