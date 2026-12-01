@props(['viewerName' => null])

@php
    $isGuest = auth()->guest();

    $ctaRoute = $isGuest ? 'login' : 'decks.index';

    $ctaUrl = Route::has($ctaRoute) ? route($ctaRoute) : null;

    $ctaLabel = $isGuest ? 'Bắt đầu học' : 'Tiếp tục học';
@endphp

<section class="fc-welcome"
        aria-labelledby="fc-welcome-title">
    <div class="fc-welcome-panel">
    <!-- 1. Khu vực lời chào -->
        <div class="fc-welcome-intro">
            <span class="fc-welcome-tag">
                {{ $isGuest ? 'CHÀO MỪNG BẠN' : 'CHÀO MỪNG TRỞ LẠI'}}
            </span>

            <h1 id="fc-welcome-title"
                class="fc-welcome-title">
                @if($isGuest)
                    Chào mừng đến IT Flashcard!
                @else
                    Chào, {{ $viewerName ?: 'bạn'}}

                    <span aria-hidden="true">👋</span>
                @endif
            </h1>

            <p class="fc-welcome-description">
                {{ $isGuest
                    ? 'Khám phá và ghi nhớ kiến thức IT mỗi ngày.'
                    : 'Tiếp tục ghi nhớ kiến thức IT mỗi ngày.'}}
            </p>

            <!-- Giới thiệu chức năng dành cho guest -->
             @if($isGuest)
                <ul class="fc-welcome-features list-unstyled mb-0">
                    <li>
                        <i class="bi bi-collection"
                            aria-hidden="true"></i>
                        Học bằng thẻ
                    </li>

                    <li>
                        <i class="bi bi-book"
                            aria-hidden="true"></i>
                        Chủ đề IT
                    </li>

                    <li>
                        <i class="bi bi-bar-chart"
                            aria-hidden="true"></i>
                        Theo dõi tiến độ
                    </li>
                </ul>
            @endif
        </div>

        <!-- 2. Hình ảnh Robot -->
         <div class="fc-welcome-art">
            <img src="{{ asset('images/robot-learning.webp') }}"
                width="180"
                height="154"
                alt=""
                decoding="async">
         </div>
         
         <!-- 3. Khung lời nhắn và nút học -->
          <div class="fc-welcome-message">
            <p>
                @if($isGuest)
                    Học tập dễ dàng, ghi nhớ hiệu quả hơn mỗi ngày.
                    Đăng nhập để bắt đầu hành trình học IT của bạn!
                @else
                    Hôm nay chúng ta cùng ôn lại một chút kiến thức IT nhé!
                    Duy trì đều đặn để ghi nhớ lâu hơn.
                @endif
            </p>

            <!-- Kích hoạt CTA khi Route đã tồn tại -->
             @if($ctaUrl)
                <a href="{{ $ctaUrl }}"
                    class="btn btn-primary fc-welcome-cta">
                    {{ $ctaLabel }}

                    <i class="bi bi-arrow-right"
                        aria-hidden="true"></i>
                </a>
            
            @else
                <button type="button"
                        class="btn btn-primary fc-welcome-cta"
                        disabled>
                    {{ $ctaLabel }}
                    <i class="bi bi-arrow-right"
                        aria-hidden="true"></i>
                </button>
            @endif
          </div>
    </div>
</section>