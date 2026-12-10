
@props(['daily' => null])

@auth
    @php
        // Cấu hình giao diện, không đặt chỉ tiêu học tập.
        $tasks = [
            'new_cards' => [
                'label' => 'Học thẻ mới',
                'icon' => 'bi-book',
                'description' => 'Học các Flashcard chưa từng học.',
            ],
            'review_cards' => [
                'label' => 'Ôn tập thẻ đến hạn',
                'icon' => 'bi-arrow-repeat',
                'description' => 'Ôn các Flashcard đến hạn hoặc quá hạn.',
            ],
        ];

        $hasGoal = $daily['has_goal'] ?? null;
    @endphp

    <section class="fc-study-tasks"
             aria-labelledby="fc-study-tasks-title">

        <h3 id="fc-study-tasks-title"
            class="fc-study-subtitle">

            Nhiệm vụ hằng ngày

        </h3>

        <ul class="fc-study-task-grid list-unstyled mb-0">

            @foreach ($tasks as $key => $item)

                @php
                    $task = $daily[$key] ?? null;

                    $target = $task['target'] ?? null;
                    $completed = $task['completed'] ?? null;
                    $actual = $task['actual_count'] ?? null;

                    $applicable = $task['is_applicable'] ?? null;
                    $done = $task['is_completed'] ?? null;

                    // Kiểm tra tính hợp lệ của dữ liệu Backend.
                    $valid = is_array($task)
                        && is_bool($hasGoal)
                        && is_int($target) && $target >= 0
                        && is_int($completed) && $completed >= 0
                        && is_int($actual) && $actual >= 0
                        && $completed === min($actual, $target)
                        && is_bool($applicable)
                        && $applicable === ($target > 0)
                        && is_bool($done)
                        && $done === ($applicable && $completed === $target);
                @endphp

                <li class="fc-study-task-card">

                    {{-- 1. Icon và thông tin nhiệm vụ --}}

                    <div class="fc-study-intro">

                        <span class="fc-study-icon"
                              aria-hidden="true">

                            <i class="bi {{ $item['icon'] }}"></i>

                        </span>

                        <div>
                            <h4 class="fc-study-task-title">
                                {{ $item['label'] }}
                            </h4>

                            <p class="fc-study-muted">
                                {{ $item['description'] }}
                            </p>
                        </div>

                    </div>

                    {{-- 2. Dữ liệu chưa hợp lệ --}}

                    @if (!$valid)

                        <p class="fc-study-task-status fc-study-muted">
                            Chưa nhận được dữ liệu nhiệm vụ hợp lệ.
                            Vui lòng tải lại trang.
                        </p>

                    {{-- 3. Nhiệm vụ không áp dụng --}}

                    @elseif (!$applicable)

                        <p class="fc-study-task-count">
                            N/A
                        </p>

                        <p class="fc-study-task-status fc-study-muted">
                            Nhiệm vụ không áp dụng hôm nay.
                        </p>

                    {{-- 4. Nhiệm vụ đang áp dụng --}}

                    @else

                        @php
                            // Phần trăm chỉ phục vụ trình bày.
                            $percent = (int) floor(
                                ($completed / $target) * 100
                            );
                        @endphp

                        <div class="fc-study-task-summary">

                            <strong class="fc-study-task-count
                                {{ $done ? 'fc-study-task-done' : '' }}">

                                {{ $completed }}/{{ $target }} thẻ

                            </strong>

                            <span class="fc-study-muted">
                                {{ $percent }}%
                            </span>

                        </div>

                        {{-- 5. Thanh tiến độ HTML5 --}}

                        <progress
                            class="fc-study-task-progress
                                {{ $done ? 'fc-study-task-progress-done' : '' }}"

                            value="{{ $completed }}"
                            max="{{ $target }}"

                            aria-label="{{ $item['label'] }}: {{ $completed }} trên {{ $target }} thẻ">

                            {{ $percent }}%

                        </progress>

                        {{-- 6. Trạng thái nhiệm vụ --}}

                        <p class="fc-study-task-status fc-study-muted
                            {{ $done ? 'fc-study-task-done' : '' }}">

                            @if ($done)

                                <i class="bi bi-check-circle"
                                   aria-hidden="true"></i>

                                Đã hoàn thành

                            @elseif (!$hasGoal)

                                Chỉ tiêu dự kiến

                            @else

                                Chưa hoàn thành

                            @endif

                        </p>

                        {{-- 7. Hoạt động thực tế vượt chỉ tiêu --}}

                        @if ($actual > $completed)

                            <p class="fc-study-muted">

                                Thực tế đã thực hiện:
                                {{ $actual }} thẻ.

                            </p>

                        @endif

                    @endif

                </li>

            @endforeach

        </ul>

    </section>

@endauth