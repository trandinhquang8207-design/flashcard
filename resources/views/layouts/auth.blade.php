<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') - Flashcard</title>
</head>
<body>
    <main>
        <a href="{{ route('home') }}">
            Trang chủ
        </a>

        @yield('content')
    </main>
</body>
</html>