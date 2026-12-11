@extends('layouts.app')

@section('title', 'Lịch sử học tập - IT Flashcards')
@section('breadcrumb', 'Lịch sử học tập')

@section('content')
    @auth
        @php
            // Chỉ kiểm tra và định dạng dữ liệu đã được Backend tính.
            $learned = $overview['learned_cards'] ?? null;
            $known = $overview['known_cards'] ?? null;
            $unknown = $overview['unknown_cards'] ?? null;
            $rate = $overview['remembered_rate'] ?? null;

            $validOverview = is_array($overview ?? null)
                && is_int($learned) && $learned >= 0
                && is_int($known) && $known >= 0 && $known <= $learned
                && is_int($unknown) && $unknown === $learned - $known
                && (is_int($rate) || is_float($rate))
                && is_finite((float) $rate) && $rate >= 0 && $rate <= 100
                && ($learned !== 0 || (float) $rate === 0.0);

            $rateLabel = $validOverview
                ? rtrim(rtrim(number_format($rate, 2, ',', '.'), '0'), ',') . '%'
                : '—';

            $metrics = [
                ['label' => 'Đã học', 'icon' => 'bi-collection', 'value' => $learned, 'class' => ''],
                ['label' => 'Đã thuộc', 'icon' => 'bi-check-circle', 'value' => $known, 'class' => 'fc-history-known'],
                ['label' => 'Chưa thuộc', 'icon' => 'bi-circle', 'value' => $unknown, 'class' => 'fc-history-unknown'],
                ['label' => 'Tỷ lệ ghi nhớ', 'icon' => 'bi-pie-chart', 'value' => $rateLabel, 'class' => ''],
            ];

            $current = $pageStreak['current_streak'] ?? null;
            $longest = $pageStreak['longest_streak'] ?? null;
            $validStreak = is_array($pageStreak ?? null)
                && is_int($current) && $current >= 0
                && is_int($longest) && $longest >= $current;

            $streaks = [
                ['label' => 'Chuỗi hiện tại', 'value' => $current],
                ['label' => 'Chuỗi dài nhất', 'value' => $longest],
            ];
        @endphp

        <section class="fc-history" aria-labelledby="fc-history-title">
            <header class="fc-history-header">
                <h1 id="fc-history-title">Lịch sử học tập</h1>
                <p>Theo dõi kết quả và sự tiến bộ qua từng ngày.</p>
            </header>

            <section class="fc-history-group" aria-labelledby="fc-history-metrics-title">
                <h2 id="fc-history-metrics-title" class="visually-hidden">Tiến độ ghi nhớ hiện tại</h2>
                <dl class="fc-history-metrics">
                    @foreach ($metrics as $metric)
                        <div class="fc-history-card {{ $metric['class'] }}">
                            <dt>
                                <span class="fc-history-icon" aria-hidden="true">
                                    <i class="bi {{ $metric['icon'] }}"></i>
                                </span>
                                <span>{{ $metric['label'] }}</span>
                            </dt>
                            <dd>{{ !$validOverview ? '—' : (is_int($metric['value']) ? number_format($metric['value'], 0, ',', '.') : $metric['value']) }}</dd>
                        </div>
                    @endforeach
                </dl>

                @if (!$validOverview)
                    <p class="fc-history-note">Chưa nhận được dữ liệu ghi nhớ hợp lệ. Vui lòng tải lại trang.</p>
                @elseif ($learned === 0)
                    <p class="fc-history-note">Chưa có thẻ đã học.</p>
                @endif
            </section>

            <section class="fc-history-group" aria-labelledby="fc-history-streak-title">
                <h2 id="fc-history-streak-title" class="visually-hidden">Chuỗi học tập</h2>
                <dl class="fc-history-streaks">
                    @foreach ($streaks as $item)
                        <div class="fc-history-card fc-history-streak">
                            <dt>
                                <span class="fc-history-icon" aria-hidden="true">
                                    <i class="bi bi-fire"></i>
                                </span>
                                <span>{{ $item['label'] }}</span>
                            </dt>
                            <dd>{{ $validStreak ? number_format($item['value'], 0, ',', '.') . ' ngày' : '—' }}</dd>
                        </div>
                    @endforeach
                </dl>
                @unless ($validStreak)
                    <p class="fc-history-note">Chưa nhận được dữ liệu chuỗi học tập hợp lệ. Vui lòng tải lại trang.</p>
                @endunless
            </section>
            
            <x-study-history :history="$history ?? null" />

            <x-category-progress :categories="$categories ?? null" />

        </section>
    @endauth
@endsection
