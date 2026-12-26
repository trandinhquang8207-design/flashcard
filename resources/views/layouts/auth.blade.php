<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>@yield('title') | IT Flashcard</title>
    <link rel="stylesheet" href="{{ asset('css/fc-auth.css') }}">
    <script defer src="{{ asset('js/fc-auth.js') }}"></script>
</head>
<body>
<header>
    <a class="brand" href="{{ route('home') }}">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 7l10-5 10 5-10 5zM2 12l10 5 10-5M2 17l10 5 10-5"/></svg>
        IT Flashcard
    </a>
    <a class="home" href="{{ route('home') }}">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 12H4m7-7-7 7 7 7"/></svg>
        Trang chủ
    </a>
</header>
<main>
<div class="shell">
    <aside aria-hidden="true">
        <svg class="art" viewBox="0 0 360 275">
            <circle cx="180" cy="141" r="132" fill="#ffffff0c" stroke="#ffffff32"/>
            <ellipse cx="180" cy="146" rx="185" ry="83" transform="rotate(-28 180 146)" stroke="#ffffff55" stroke-dasharray="4 7"/>
            <rect x="67" y="56" width="226" height="160" rx="18" fill="#87d9ff" transform="rotate(-16 180 136)"/>
            <rect x="67" y="56" width="226" height="160" rx="18" fill="#b7cdff" transform="rotate(12 180 136)"/>
            <g transform="rotate(-4 180 137)">
                <rect x="64" y="60" width="232" height="164" rx="18" fill="#072358" opacity=".2"/>
                <rect x="64" y="52" width="232" height="164" rx="18" fill="white"/>
                <g fill="#c6dbf7"><circle cx="86" cy="74" r="4"/><circle cx="99" cy="74" r="4"/><circle cx="112" cy="74" r="4"/></g>
                <path d="M149 109l-23 21 23 21m62-42 23 21-23 21m-22-53-18 64" stroke="#0057b8" stroke-width="10"/>
                <path d="M126 190h108" stroke="#dce9f9" stroke-width="6"/>
                <path d="M126 190h68" stroke="#509dfa" stroke-width="6"/>
            </g>
            <circle cx="281" cy="206" r="29" fill="#6ceace"/>
            <path d="M269 206l8 8 16-18" stroke="#06487f" stroke-width="6"/>
            <path fill="#ffdc80" d="M51 35q2 18 19 20-17 1-19 20-2-19-19-20 17-2 19-20M301 15q2 12 13 14-11 1-13 14-1-13-13-14 12-2 13-14"/>
            <circle cx="48" cy="225" r="6" fill="#7fe8dd"/>
        </svg>
        <div class="pitch"><strong>Học từng thẻ.<br>Nhớ từng khái niệm.</strong>
        <p>Ôn lại kiến thức IT theo lịch học của bạn và theo dõi tiến độ mỗi ngày.</p></div>
    </aside>
    <section aria-labelledby="heading">
        @yield('content')
    </section>
</div>
</main>
</body>
</html>