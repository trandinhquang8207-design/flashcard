@php

    $menuItems = [
    [
        'label' => 'Trang chủ',
        'icon' => 'bi-house-door-fill',
        'route' => 'home',
    ],
    [
        'label' => 'Lộ trình IT',
        'icon' => 'bi-diagram-3',
        'route' => 'roadmap.index',
    ],
    [
        'label' => 'Flashcard',
        'icon' => 'bi-collection',
        'route' => 'decks.index',
    ],
    [
        'label' => 'Thuật ngữ',
        'icon' => 'bi-book',
        'route' => null,
    ],
    [
        'label' => 'Lập trình',
        'icon' => 'bi-code-slash',
        'route' => null,
    ],
    [
        'label' => 'Cơ sở dữ liệu',
        'icon' => 'bi-database',
        'route' => null,
    ],
    [
        'label' => 'Mạng máy tính',
        'icon' => 'bi-wifi',
        'route' => null,
    ],
    [
        'label' => 'Thuật toán',
        'icon' => 'bi-diagram-2',
        'route' => null,
    ],
    ];
    //Kiểm tra Route đăng nhập
    $loginUrl = Route::has('login') ? route('login') : null;

@endphp

<aside class="app-sidebar">
    {{--1. Logo và thương hiệu --}}
    <a href="{{ route('home') }}" class ="app-brand" aria-label="IT Flashcard - Trang chủ">
        <i class="bi bi-layers" aria-hidden="true"></i>
        <span class="sidebar-label">IT Flashcard</span>
    </a>
    <!-- 2. Danh sách điều hướng -->
    <nav class="sidebar-menu" aria-label="Menu chính">
        <ul class="sidebar-list">
            @foreach($menuItems as $item)
                @php
                    $url = null;
                    $isActive = $item['route'] && request()->routeIs($item['route']);

                    //Trang chủ luon được truy cập
                    if($item['route'] === 'home') {
                        $url = route('home');
                    }
                    //Guest phải đăng nhập
                    elseif(auth()->guest()){
                        $url = $loginUrl;
                    }
                    //User chức năng đăng nhập đã có
                    elseif(
                        $item['route'] && Route::has($item['route'])
                    ){
                        $url = route($item['route']);
                    }
                @endphp

                <li class="sidebar-item">
                    <a
                        @if($url)
                            href = "{{ $url }}"
                        @else
                            aria-disabled="true"
                        @endif

                        class="sidebar-link {{ $isActive ? 'active' : '' }}
                                            {{ !$url ? 'is-pending' : ''}}"
                        aria-label="{{ $item['label'] }}"

                        title="{{ $url ? $item['label'] : $item['label'] . ' - chưa kích hoạt' }}"
                        @if($isActive)
                            aria-current="page"
                        @endif
                    >
                        <i class="bi {{$item['icon']}}" aria-hidden="true"></i>
                        <span class="sidebar-label">
                            {{$item['label']}}
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>
    <!-- 3. Nút thu gọn và mở rộng -->
     
</aside>