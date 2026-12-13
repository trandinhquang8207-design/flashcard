@props(['categories' => null])

@auth
    <section class="fc-history-panel" aria-labelledby="fc-history-category-title">
        <h2 id="fc-history-category-title" class="fc-history-subtitle">Tiến độ theo chủ đề</h2>

        @if(!is_array($categories))
            <p class="fc-history-note">Chưa nhận được dữ liệu chủ đề hợp lệ.</p>

        @elseif($categories === [])
            <p class="fc-history-note">Chưa có dữ liệu tiến độ theo chủ đề.</p>

        @else
            <ul class="fc-history-category-list list-unstyled mb-0">
                @foreach($categories as $category)
                    @php
                        $row = is_array($category) ? $category : [];
                        $name = $row['category_name'] ?? null;
                        $rate = $row['remembered_rate'] ?? null;
                        $learned = $row['learned_cards'] ?? null;
                        $known = $row['known_cards'] ?? null;
                        $unknown = $row['unknown_cards'] ?? null;
                        $valid = is_array($category)
                            && is_string($name) && trim($name) !== ''
                            && is_int($learned) && $learned >= 0
                            && is_int($known) && $known >= 0 && $known <= $learned
                            && is_int($unknown) && $unknown === $learned - $known
                            && (is_int($rate) || is_float($rate))
                            && is_finite((float) $rate) && $rate >= 0 && $rate <= 100
                            && ($learned !== 0 || (float) $rate === 0.0);
                        $label = is_string($name) && trim($name) !== '' ? $name : 'Chủ đề không xác định';
                        $rateLabel = $valid
                            ? rtrim(rtrim(number_format($rate, 2, ',', '.'), '0'), ',') . '%'
                            : '-';
                    @endphp

                    <li>
                        <div class="fc-history-category-heading">
                            <strong>{{ $label }}</strong>
                            <span>{{ $rateLabel }}</span>
                        </div>
                        @if($valid)
                            <progress class="fc-history-category-progress" value="{{ $rate }}" max="100"
                                aria-label="Tỷ lệ ghi nhớ {{ $label }}">{{ $rateLabel }}</progress>
                        @else  
                            <p class="fc-history-note">Dữ liệu chủ đề không hợp lệ.</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endauth