@props(['overview' => null])

@auth
    @php
        // Chỉ đọc thống kê hiện trạng do StudyStatisticsService cung cấp.
        $learned = $overview['learned_cards'] ?? null;
        $known = $overview['known_cards'] ?? null;
        $unknown = $overview['unknown_cards'] ?? null;
        $rate = $overview['remembered_rate'] ?? null;

        $validCounts = is_array($overview)
            && is_int($learned) && $learned >= 0
            && is_int($known) && $known >= 0
            && is_int($unknown) && $unknown >= 0
            && $known <= $learned
            && $unknown === $learned - $known;

        $validRate = (is_int($rate) || is_float($rate))
            && is_finite((float) $rate)
            && $rate >= 0 && $rate <= 100;

        // Kho rỗng có tỷ lệ 0% theo hợp đồng Backend.
        $validOverview = $validCounts && $validRate
            && ($learned !== 0 || (float) $rate === 0.0);

        
        // Cấu hình các chỉ số và màu bổ sung.
        // Chỉ số Đã học sử dụng màu mặc định của card.
        $metrics = [
            [
                'label' => 'Đã học',
                'icon' => 'bi-collection',
                'value' => $learned,
                'class' => '',
            ],
            [
                'label' => 'Đã thuộc',
                'icon' => 'bi-check-circle',
                'value' => $known,
                'class' => 'fc-study-metric-known',
            ],
            [
                'label' => 'Chưa thuộc',
                'icon' => 'bi-circle',
                'value' => $unknown,
                'class' => 'fc-study-metric-unknown',
            ],
        ];


        // Chỉ định dạng phần trăm, không tính lại công thức ghi nhớ.
        $ringValue = $validOverview ? number_format($rate, 2, '.', '') : null;
        $rateLabel = $validOverview
            ? rtrim(rtrim(number_format($rate, 2, ',', '.'), '0'), ',') . '%'
            : '—';
    @endphp

    <section class="fc-study-region fc-study-overview" aria-labelledby="fc-study-overview-title">
        <header class="fc-study-overview-header">
            <h3 id="fc-study-overview-title" class="fc-study-subtitle">
                Tổng quan tiến độ ghi nhớ
            </h3>

            @if (Route::has('study.history.page'))
                <a href="{{ route('study.history.page') }}"
                   class="btn btn-outline-primary btn-sm fc-study-overview-link">
                    Xem chi tiết <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            @else
                <div class="fc-study-overview-action">
                    <button type="button" class="btn btn-outline-primary btn-sm fc-study-overview-link" disabled>
                        Xem chi tiết <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </button>
                    <span class="fc-study-muted">Trang lịch sử chưa khả dụng.</span>
                </div>
            @endif
        </header>

        <div class="fc-study-overview-layout">
            <div class="fc-study-overview-ring">
                <svg viewBox="0 0 110 110" aria-hidden="true" focusable="false">
                    <circle class="fc-study-overview-track" cx="55" cy="55" r="44" />
                    @if ($validOverview && $rate > 0)
                        <circle class="fc-study-overview-fill"
                                cx="55" cy="55" r="44" pathLength="100"
                                stroke-dasharray="{{ $ringValue }} 100"
                                transform="rotate(-90 55 55)" />
                    @endif
                </svg>
                <div class="fc-study-overview-ring-label">
                    <strong>{{ $rateLabel }}</strong>
                    <span>Ghi nhớ</span>
                </div>
            </div>

            <dl class="fc-study-overview-metrics">
                @foreach ($metrics as $metric)
                    <div class="fc-study-overview-metric {{ $metric['class'] }}">
                        <dt>
                            <span class="fc-study-icon" aria-hidden="true">
                                <i class="bi {{ $metric['icon'] }}"></i>
                            </span>
                            <span>{{ $metric['label'] }}</span>
                        </dt>
                        <dd>{{ $validOverview ? number_format($metric['value'], 0, ',', '.') : '—' }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>

        <p class="fc-study-muted">
            @if (!$validOverview)
                Chưa nhận được dữ liệu ghi nhớ hợp lệ. Vui lòng tải lại trang.
            @elseif ($learned === 0)
                Chưa có thẻ đã học.
            @else
                Tỷ lệ thẻ đã thuộc trong số thẻ đã học hiện tại.
            @endif
        </p>
    </section>
@endauth
