@props(['history' => null])

@auth
    @php
        $periods = [
            'today' => 'Hôm nay',
            '7_days' => '7 ngày',
            '30_days' => '30 ngày',
            'all' => 'Tất cả',
            'custom' => 'Tùy chọn',
        ];
        $initialPeriod = is_array($history) ? ($history['period'] ?? null) : null;
        $validPeriod = is_string($initialPeriod) && isset($periods[$initialPeriod]);
    @endphp

    <section class="fc-history-panel fc-history-activity"
             aria-labelledby="fc-history-activity-title"
             data-history-activity
             data-history-url="{{ Route::has('study.history') ? route('study.history') : '' }}"
             data-history-initial="{{ json_encode($history, JSON_INVALID_UTF8_SUBSTITUTE) }}">
        <header>
            <h2 id="fc-history-activity-title" class="fc-history-subtitle">Hoạt động học tập</h2>

        </header>

        {{-- Chỉ kích hoạt các nút sau khi JavaScript đã khởi tạo. --}}
        <fieldset class="fc-history-activity-controls" data-history-controls disabled>
            <legend class="visually-hidden">Khoảng thời gian thống kê</legend>
            <div class="fc-history-activity-filters">
                @foreach ($periods as $key => $label)
                    <button type="button" class="fc-history-activity-filter"
                            data-period="{{ $key }}"
                            aria-pressed="{{ $validPeriod && $initialPeriod === $key ? 'true' : 'false' }}"
                            aria-controls="fc-history-activity-results">{{ $label }}</button>
                @endforeach
            </div>
            <form class="fc-history-activity-custom" data-history-custom hidden novalidate>
                <div>
                    <label for="fc-history-from">Từ ngày</label>
                    <input class="form-control" type="date" id="fc-history-from" name="from"
                           aria-describedby="fc-history-from-error" required>
                    <p id="fc-history-from-error" class="fc-history-activity-error" data-field-error="from"></p>
                </div>
                <div>
                    <label for="fc-history-to">Đến ngày</label>
                    <input class="form-control" type="date" id="fc-history-to" name="to"
                           aria-describedby="fc-history-to-error" required>
                    <p id="fc-history-to-error" class="fc-history-activity-error" data-field-error="to"></p>
                </div>
                <button type="submit" class="btn btn-primary fc-history-activity-apply">Áp dụng</button>
            </form>
        </fieldset>
        <p class="fc-history-note" data-history-status role="status" aria-live="polite"></p>
        <p class="fc-history-activity-error" data-history-error role="alert" hidden></p>
        @if (Route::has('login'))
            <a href="{{ route('login') }}" data-history-login hidden>Đăng nhập lại</a>
        @endif
        <p class="fc-history-note" data-history-inactive>Đang khởi tạo biểu đồ. Nếu bộ lọc không hoạt động, hãy tải lại trang.</p>
        <noscript><p class="fc-history-note">Bật JavaScript để lọc và xem biểu đồ lịch sử.</p></noscript>

        <div id="fc-history-activity-results" class="fc-history-activity-results" aria-busy="false">
            <p class="fc-history-note" data-history-range>
                @if ($validPeriod)
                    Khoảng đang hiển thị: {{ $periods[$initialPeriod] }}.
                @else
                    Chưa có dữ liệu lịch sử hợp lệ.
                @endif
            </p>
            <p class="fc-history-note">Hoạt động được đếm theo thẻ và ngày, không phải số thẻ duy nhất trong toàn bộ khoảng.</p>
            <p class="fc-history-note" data-history-empty hidden>Chưa có lịch sử trong khoảng thời gian này.</p>
            <div class="fc-history-activity-chart" data-history-chart hidden>
                <div class="fc-history-chart-legend"><span><i class="fc-history-chart-key fc-history-new-key"></i> Học mới</span><span><i class="fc-history-chart-key fc-history-review-key"></i> Ôn tập</span></div>
                <p class="fc-history-note" data-history-chart-note></p>
                <div class="fc-history-chart-scroll" tabindex="0" aria-label="Biểu đồ hoạt động theo ngày, cuộn ngang nếu cần">
                    <div class="fc-history-chart" data-history-days></div>
                </div>
                <div class="fc-history-activity-pagination" data-history-pagination hidden>
                    <button type="button" class="btn btn-outline-secondary" data-history-prev>Ngày mới hơn</button>
                    <span class="fc-history-note" data-history-page aria-live="polite"></span>
                    <button type="button" class="btn btn-outline-secondary" data-history-next>Ngày cũ hơn</button>
                </div>
            </div>
        </div>
    </section>
@endauth
