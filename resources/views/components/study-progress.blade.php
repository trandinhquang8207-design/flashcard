
@props(['dashboard' => null])

<section id="study-progress"
         class="fc-study"
         aria-labelledby="fc-study-title">

    <div class="fc-study-panel">

        {{-- 1. Tiêu đề dùng chung --}}

        <header class="fc-study-header">

            <h2 id="fc-study-title"
                class="fc-study-title">

                Tiến độ học tập

            </h2>

            <p class="fc-study-muted">
                Xây dựng thói quen học IT mỗi ngày.
            </p>

        </header>


        {{-- 2. Giao diện Guest --}}

        @guest

            <div class="fc-study-guest">

                <div class="fc-study-intro">

                    <span class="fc-study-icon"
                          aria-hidden="true">

                        <i class="bi bi-bullseye"></i>

                    </span>

                    <div>

                        <h3 class="fc-study-subtitle">
                            Bắt đầu hành trình học tập của bạn
                        </h3>

                        <p class="fc-study-muted">
                            Đăng nhập để hoàn thành nhiệm vụ hằng ngày
                            và duy trì chuỗi học tập.
                        </p>

                    </div>

                </div>


                <ul class="fc-study-features list-unstyled mb-0">

                    <li>
                        <i class="bi bi-bullseye"
                           aria-hidden="true"></i>

                        <span>Mục tiêu ngày</span>
                    </li>

                    <li>
                        <i class="bi bi-fire"
                           aria-hidden="true"></i>

                        <span>Chuỗi học tập</span>
                    </li>

                    <li>
                        <i class="bi bi-bar-chart"
                           aria-hidden="true"></i>

                        <span>Tiến độ cá nhân</span>
                    </li>

                </ul>


                <div class="fc-study-actions">

                    @if (Route::has('login'))

                        <a href="{{ route('login') }}"
                           class="btn btn-primary fc-study-login">

                            <i class="bi bi-box-arrow-in-right"
                               aria-hidden="true"></i>

                            Đăng nhập ngay

                        </a>

                    @else

                        <button type="button"
                                class="btn btn-primary fc-study-login"
                                disabled>

                            Đăng nhập ngay

                        </button>

                    @endif

                </div>

            </div>


        {{-- 3. Giao diện User --}}

        @else

            @php
                // Chỉ đọc dữ liệu đã được HomeController cung cấp.
                $daily = $dashboard['daily'] ?? null;
                $overview = $dashboard['overview'] ?? null;
                $history = $dashboard['history'] ?? null;
                $categories = $dashboard['categories'] ?? null;
                $streak = $dashboard['streak'] ?? null;

                $hasDashboard = is_array($dashboard)
                    && is_array($daily)
                    && is_array($overview)
                    && is_array($history)
                    && is_array($categories)
                    && is_array($streak)
                    && isset($daily['study_date'])
                    && is_bool($daily['has_goal'] ?? null)
                    && is_bool($daily['is_completed'] ?? null)
                    && is_bool($daily['new_cards']['is_applicable'] ?? null)
                    && is_bool($daily['review_cards']['is_applicable'] ?? null);
            @endphp


            {{-- 4. Kiểm tra dữ liệu Backend --}}

            @if (!$hasDashboard)

                <p class="fc-study-notice">

                    Chưa nhận được đầy đủ dữ liệu tiến độ học tập.
                    Vui lòng tải lại trang.

                </p>

            @else

                {{-- 5. Mục tiêu hôm nay --}}

                <div class="fc-study-goal">

                    <div class="fc-study-intro">

                        <span class="fc-study-icon"
                              aria-hidden="true">

                            <i class="bi bi-bullseye"></i>

                        </span>

                        <div>

                            <h3 class="fc-study-subtitle">
                                Mục tiêu hôm nay
                            </h3>

                            <p class="fc-study-muted">

                                Ngày học:

                                <time datetime="{{ $daily['study_date'] }}">
                                    {{ $daily['study_date'] }}
                                </time>

                            </p>

                        </div>

                    </div>


                    <p class="fc-study-state">

                        @if ($daily['is_completed'])

                            <i class="bi bi-check-circle"
                               aria-hidden="true"></i>

                            Đã hoàn thành mục tiêu hôm nay.

                        @elseif (!$daily['new_cards']['is_applicable']
                            && !$daily['review_cards']['is_applicable'])

                            Không có nhiệm vụ áp dụng hôm nay.

                        @elseif (!$daily['has_goal'])

                            Mục tiêu dự kiến — chưa chốt mục tiêu ngày.

                        @else

                            Hoàn thành nhiệm vụ để duy trì chuỗi học tập.

                        @endif

                    </p>

                </div>


                {{-- FE-06.4.3: bổ sung nhiệm vụ chi tiết tại vùng mục tiêu. --}}


                {{-- 6. Tổng quan học tập --}}

                <div class="fc-study-region fc-study-overview">

                    <h3 class="fc-study-subtitle">
                        Tổng quan học tập
                    </h3>

                    <p class="fc-study-muted">
                        Các chỉ số chi tiết sẽ được bổ sung ở bước tiếp theo.
                    </p>

                </div>


                {{-- 7. Lịch sử học tập --}}

                <div class="fc-study-region">

                    <h3 class="fc-study-subtitle">
                        Lịch sử học tập
                    </h3>

                    @if (($history['days'] ?? null) === [])

                        <p class="fc-study-muted">
                            Chưa có lịch sử trong khoảng thời gian hiện tại.
                        </p>

                    @else

                        <p class="fc-study-muted">
                            Chi tiết lịch sử chưa được hiển thị.
                        </p>

                    @endif

                </div>


                {{-- 8. Tiến độ theo chủ đề --}}

                <div class="fc-study-region">

                    <h3 class="fc-study-subtitle">
                        Tiến độ theo chủ đề
                    </h3>

                    @if ($categories === [])

                        <p class="fc-study-muted">
                            Chưa có dữ liệu tiến độ theo chủ đề.
                        </p>

                    @else

                        <p class="fc-study-muted">
                            Chi tiết tiến độ theo chủ đề chưa được hiển thị.
                        </p>

                    @endif

                </div>

            @endif

        @endguest

    </div>

</section>
