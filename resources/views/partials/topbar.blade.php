<header class="app-topbar">
    <div class="topbar-left">
        <nav aria-label ="Đường dẫn">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item">
                    <a href="{{ route('home') }}" class="fw-bold text-decoration-none">
                        IT Flashcards
                    </a>
                </li>

                <li class="breadcrumb-item active d-none d-md-block" aria-current="page"> 
                    @yield('breadcrumb','Trang chủ')
                </li>
            </ol>
        </nav>
    </div>

    <!-- Thanh tìm kiếm -->
    {{-- Khu vực Streak và tìm kiếm (chỉ hiển thị cho Guest và người học) --}}
    @unless (auth()->user()?->can('admin'))
    <div class="topbar-center">

        {{-- 1. Hiển thị chuỗi ngày học liên tiếp --}}
        @if (is_int($topbarStreak ?? null))

            <span class="topbar-streak"
                aria-label="Chuỗi học tập {{ $topbarStreak }} ngày">

                <i class="bi bi-fire"
                aria-hidden="true"></i>

                <span>{{ $topbarStreak }} ngày</span>

            </span>

        @endif


        {{-- 2. Guest được chuyển đến đăng nhập --}}
        @if (auth()->guest() && Route::has('login'))

            <a href="{{ route('login') }}"

            class="topbar-search topbar-search-link"

            aria-label="Đăng nhập để tìm kiếm Flashcard">

                <i class="bi bi-search topbar-search-icon"
                aria-hidden="true"></i>

                <span class="topbar-search-placeholder">
                    Tìm kiếm
                </span>

            </a>


        {{-- 3. User được phép tìm kiếm --}}
        @elseif (
            auth()->user()?->can('learn')
            && config(
                'flashcard_navigation.flashcards.search_enabled',
                false
            ) === true
            && Route::has('decks.index')
        )

            <form action="{{ route('decks.index') }}"
                method="GET"
                class="topbar-search-form"
                role="search"
                aria-label="Tìm kiếm Flashcard">

                <div class="topbar-search">

                    {{-- Nút thực hiện tìm kiếm --}}
                    <button type="submit"
                            class="topbar-search-submit"
                            aria-label="Tìm kiếm bộ thẻ">

                        <i class="bi bi-search topbar-search-icon"
                        aria-hidden="true"></i>

                    </button>

                    {{-- Từ khóa tìm kiếm --}}
                    <input type="search"
                        id="topbar-search-input"
                        value="{{ $keyword ?? '' }}"
                        name="q"
                        class="topbar-search-input"
                        placeholder="Tìm kiếm"
                        aria-label="Từ khóa Flashcard"
                        maxlength="100"
                        autocomplete="off">

                </div>

            </form>


        {{-- 4. Trạng thái chưa khả dụng --}}
        @else

            <button type="button"
                    class="topbar-search"
                    aria-label="Tìm kiếm chưa khả dụng"
                    disabled>

                <i class="bi bi-search topbar-search-icon"
                aria-hidden="true"></i>

                <span class="topbar-search-placeholder">
                    Tìm kiếm
                </span>

            </button>

        @endif

    </div>
    @endunless

    <div class="topbar-right">
        @guest
            <div class="topbar-actions">
                @if(Route::has('login'))
                    <a href="{{ route('login') }}"
                        class="btn btn-outline-primary btn-sm topbar-login">
                        <i class="bi bi-person-circle" aria-hidden="true"></i>
                        <span>Đăng nhập</span>
                    </a>
                @else
                <button type="button"
                        class="btn btn-outline-primary btn-sm topbar-login"
                        disabled>
                    <i class="bi bi-person-circle" aria-hidden="true"></i>
                    <span>Đăng nhập</span>    
                </button>
                @endif

                @if(Route::has('register'))
                    <a href="{{ route('register') }}"
                        class="btn btn-primary btn-sm">Đăng ký</a>
                
                @else
                    <button type="button" class="btn btn-primary btn-sm" disabled>Đăng ký</button>
                @endif
            </div>
        @endguest

        @auth
            @if(Route::has('logout') && in_array('POST', Route::getRoutes()->getByName('logout')->methods(), true))
                <div class="dropdown">
                    <button type="button" class="topbar-user dropdown-toggle"
                            id="topbar-account" data-bs-toggle="dropdown" aria-expanded="false"
                            aria-label="Menu tài khoản {{ auth()->user()->name }}">
                            <i class="bi bi-person-circle" aria-hidden="true"></i>
                            <span class="topbar-user-name"> {{ auth()->user()->name }}</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="topbar-account">
                        <li>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="dropdown-item">Đăng xuất</button>
                            </form>
                        </li>
                    </ul>
                </div>
            @else
                <div class="topbar-user">
                    <i class="bi bi-person-circle" aria-hidden="true"></i>
                    <span class="topbar-user-name"> {{ auth()->user()->name }}</span>
                </div>
            @endif
        @endauth
    </div>

</header>