@php 
    $isGuest = auth()->guest();
    $items = config('flashcard_navigation', []);
@endphp

<section class="fc-quick"
        aria-labelledby="fc-quick-title">
    
    <h2 id="fc-quick-title"
        class="fc-quick-title">
        Vào học nhanh
    </h2>

    <ul class="fc-quick-grid
        {{ $isGuest ? 'fc-quick-grid-guest' : 'fc-quick-grid-user' }}
        list-unstyled mb-0">
        
        @foreach($items as $key => $item)
            @continue(
                $key === 'home'
                || ($isGuest && !$item['guest'])
            )

            @php
                $routeName = $isGuest
                    ? 'login'
                    : $item['route'];

                $url = $routeName && Route::has($routeName)
                    ? route($routeName)
                    : null;
            @endphp

            <li class="fc-quick-item">
                <a class="fc-quick-card"
                    @if($url)
                        href="{{ $url }}"
                    @else
                        role="link"
                        aria-disabled="true"
                        tabindex="-1"
                    @endif>
                    <span class="fc-quick-icon"
                        aria-hidden="true">
                        <i class="bi {{$item['icon']}}"></i>
                    </span>

                    <span class="fc-quick-label">
                        {{ $item['label'] }}
                    </span>

                    <span class="fc-quick-description">
                        {{ $item['description']}}
                    </span>

                    @if(!$url)
                        <small class="fc-quick-status">
                            Chưa khả dụng
                        </small>
                    @endif
                </a>
            </li>
        @endforeach
    </ul>
</section>