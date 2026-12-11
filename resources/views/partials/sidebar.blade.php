
@php
    $isGuest = auth()->guest();
    $menuItems = config('flashcard_navigation', []);
@endphp

<aside class="app-sidebar">

    {{-- 1. Logo và thương hiệu --}}

    <a href="{{ route('home') }}"
       class="app-brand"
       aria-label="IT Flashcard - Trang chủ">

        <i class="bi bi-layers"
           aria-hidden="true"></i>

        <span class="sidebar-label">
            IT Flashcard
        </span>

    </a>


    {{-- 2. Danh sách điều hướng --}}

    <nav class="sidebar-menu"
         aria-label="Menu chính">

        <ul class="sidebar-list">

            @foreach ($menuItems as $key => $item)

                @continue($isGuest && !$item['guest'])

                @php
                    $routeName = $isGuest && $key !== 'home'
                        ? 'login'
                        : $item['route'];

                    $url = $routeName && Route::has($routeName)
                        ? route($routeName)
                        : null;

                    $isActive = $item['active'] !== []
                        && request()->routeIs(...$item['active']);

                    $isCurrentPage = $isActive
                        && $item['route']
                        && request()->routeIs($item['route']);

                    $label = $item['label'];

                    $accessibleLabel = $url
                        ? $label
                        : $label . ' - chưa khả dụng';
                @endphp

                <li class="sidebar-item">

                    <a class="sidebar-link
                        {{ $isActive ? 'active' : '' }}
                        {{ !$url ? 'is-pending' : '' }}"

                       @if ($url)

                           href="{{ $url }}"

                       @else

                           role="link"
                           aria-disabled="true"
                           tabindex="-1"

                       @endif

                       aria-label="{{ $accessibleLabel }}"

                       title="{{ $accessibleLabel }}"

                       @if ($isActive)

                           aria-current="{{ $isCurrentPage
                               ? 'page'
                               : 'true' }}"

                       @endif>

                        <i class="bi {{ $item['icon'] }}"
                           aria-hidden="true"></i>

                        <span class="sidebar-label">
                            {{ $label }}
                        </span>

                    </a>

                </li>

            @endforeach

        </ul>

    </nav>

</aside>
