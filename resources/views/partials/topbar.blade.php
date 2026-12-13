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
    <div class="topbar-center">
        
        @if(auth()->guest() && Route::has('login'))
            <a href="{{ route('login') }}"
                class="topbar-search topbar-search-link"
                aria-label="Đi đến trang đăng nhập để tìm kiếm">
                <i class="bi bi-search topbar-search-icon" 
                    aria-hidden="true"></i>
                <span class="topbar-search-placeholder">Tìm Kiếm</span>
            </a>
        
        @elseif(
            auth()->check() 
            && config('flashcard_navigation.flashcards.search_enabled', false) === true
            && Route::has('decks.index')
        )
        <!-- User: Form tìm kiếm -->
            <form action="{{ route('decks.index') }}"
                method = "GET"
                class = "topbar-search-form"
                role = "search"
                aria-label="Tìm kiếm">
                <label for="topbar-search-input"
                    class="topbar-search">
                    <i class="bi bi-search topbar-search-icon"
                        aria-hidden="true"></i>
                    <input type="search"
                        id="topbar-search-input"
                        name="q"
                        class="topbar-search-input"
                        placeholder="Tìm Kiếm"
                        autocomplete="off">
                </label>
            </form>
        @else
        <!-- Hiển thị khi backedn chưa hoàn thành -->
            <button type="button"
                class="topbar-search"
                aria-label="Tìm kiếm chưa khả dụng"
                disabled>
                <i class="bi bi-search topbar-search-icon"
                    aria-hidden="true"></i>
                <span class="topbar-search-placeholder">Tìm kiếm</span>
            </button>
         @endif
    </div>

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