@php
    // Cấu hình điều hướng giao diện
    $items = [
        [
        'label' => 'Flashcard',
        'icon' => 'bi-collection',
        'description' => 'Học thẻ ghi nhớ',
        'route' => 'decks.index',
        ],
        [
        'label' => 'Lập trình',
        'icon' => 'bi-code-slash',
        'description' => 'Kiến thức, cú pháp',
        'route' => null,
        ],
        [
        'label' => 'Cơ sở dữ liệu',
        'icon'=> 'bi-database',
        'description' => 'SQL, Thiết kế CSDL',
        'route' => null,
        ],
        [
        'label' => 'Mạng máy tính',
        'icon' => 'bi-wifi',
        'description' => 'Kiến thức mạng',
        'route' => null,
        ],
        [
        'label' => 'Thuật toán',
        'icon' => 'bi-diagram-2',
        'description' => 'Cấu trúc và giải thuật',
        'route' => null,
        ], 
    ];

    $isGuest = auth()->guest();
@endphp

<section class="fc-quick"
        aria-labelledby="fc-quick-title">
    <h2 id="fc-quick-title"
        class="fc-quick-title">
        Vào học nhanh
    </h2>

    <ul class="fc-quick-grid list-unstyled mb-0">
        @foreach ($items as $item)
            @php
                $routeName = $isGuest ? 'login' : $item['route'];
                $url = $routeName && Route::has($routeName) ? route($routeName) : null;
            @endphp

            <li class="fc-quick-item">
                <a class="fc-quick-card"
                    @if($url)
                        href="{{ $url }}"
                    @else
                        role="link"
                        aria-disabled="true"
                    @endif>

                    <span class="fc-quick-icon"
                        aria-hidden="true">
                        <i class="bi {{ $item['icon'] }}"></i>
                    </span>
                    
                    <span class="fc-quick-label">
                        {{ $item['label'] }}
                    </span>

                    <span class="fc-quick-description">
                        {{ $item['description'] }}
                    </span>
                </a>
            </li>
        @endforeach    
    </ul>

</section>