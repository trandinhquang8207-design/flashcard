@props(['daily' => null, 'overview' => null])

@auth
    @php
        // Đếm nhiệm vụ từ các trạng thái Backend, không cập nhật nghiệp vụ.
        $applicableTasks = 0;
        $completedTasks = 0;
        $hasGoal = $daily['has_goal'] ?? null;
        $dayCompleted = $daily['is_completed'] ?? null;
        $validDaily = is_array($daily)
            && is_bool($hasGoal) && is_bool($dayCompleted);

        foreach (['new_cards', 'review_cards'] as $key) {
            $task = $daily[$key] ?? null;
            $target = $task['target'] ?? null;
            $completed = $task['completed'] ?? null;
            $actual = $task['actual_count'] ?? null;
            $applicable = $task['is_applicable'] ?? null;
            $done = $task['is_completed'] ?? null;

            if (!is_array($task)
                || !is_int($target) || $target < 0
                || !is_int($actual) || $actual < 0
                || !is_int($completed) || $completed !== min($actual, $target)
                || !is_bool($applicable) || $applicable !== ($target > 0)
                || !is_bool($done) || $done !== ($applicable && $completed === $target)) {
                $validDaily = false;
                break;
            }

            if ($applicable) {
                $applicableTasks++;
                if ($done) {
                    $completedTasks++;
                }
            }
        }

        // Kiểm tra sự nhất quán với trạng thái ngày chính thức.
        $allDone = $applicableTasks > 0 && $completedTasks === $applicableTasks;
        $validDaily = $validDaily
            && $dayCompleted === ($hasGoal && $allDone)
            && (!$allDone || $hasGoal);

        $percent = $validDaily && $applicableTasks > 0
            ? (int) floor(100 * $completedTasks / $applicableTasks)
            : null;

        // Nhãn tĩnh; giá trị lấy từ overview của Backend.
        $metrics = [
            'learned_cards' => ['label' => 'Thẻ đã học', 'icon' => 'bi-collection'],
            'known_cards' => ['label' => 'Thẻ đã nhớ', 'icon' => 'bi-check-circle'],
            'due_cards' => ['label' => 'Thẻ đến hạn', 'icon' => 'bi-clock'],
            'completed_days' => ['label' => 'Ngày hoàn thành', 'icon' => 'bi-calendar-check'],
        ];
    @endphp

    <section class="fc-study-region fc-study-overview"
             aria-labelledby="fc-study-overview-title">
        <h3 id="fc-study-overview-title" class="fc-study-subtitle">
            Tổng quan học tập
        </h3>

        <div class="fc-study-overview-layout">
            <div class="fc-study-overview-goal">
                <div class="fc-study-overview-ring {{ $validDaily && $dayCompleted ? 'fc-study-overview-ring-done' : '' }}">
                    <svg viewBox="0 0 110 110" aria-hidden="true" focusable="false">
                        <circle class="fc-study-overview-track"
                                cx="55" cy="55" r="44" />
                        @if ($percent !== null && $percent > 0)
                            <circle class="fc-study-overview-fill"
                                    cx="55" cy="55" r="44" pathLength="100"
                                    stroke-dasharray="{{ $percent }} 100"
                                    transform="rotate(-90 55 55)" />
                        @endif
                    </svg>
                    <div class="fc-study-overview-ring-label">
                        <strong>{{ $percent === null ? '—' : $percent . '%' }}</strong>
                        <span>mục tiêu</span>
                    </div>
                </div>

                <div class="fc-study-overview-goal-text">
                    @if (!$validDaily)
                        <strong>Chưa có dữ liệu mục tiêu hợp lệ</strong>
                        <p class="fc-study-muted">Vui lòng tải lại trang.</p>
                    @elseif ($applicableTasks === 0)
                        <strong>Không có nhiệm vụ áp dụng</strong>
                        <p class="fc-study-muted">Không tính tỷ lệ hoàn thành hôm nay.</p>
                    @else
                        <strong>Đã xong {{ $completedTasks }}/{{ $applicableTasks }} nhiệm vụ</strong>
                        <p class="fc-study-muted">
                            @if ($dayCompleted)
                                Đã hoàn thành mục tiêu hôm nay.
                            @elseif (!$hasGoal)
                                Mục tiêu dự kiến — chưa chốt.
                            @else
                                Tiến độ nhiệm vụ hôm nay.
                            @endif
                        </p>
                    @endif
                </div>
            </div>

            <div class="fc-study-overview-details">
                <p class="fc-study-muted">Thống kê hiện tại và tích lũy</p>
                <dl class="fc-study-overview-metrics">
                    @foreach ($metrics as $key => $metric)
                        @php
                            $value = $overview[$key] ?? null;
                            $validValue = is_int($value) && $value >= 0;
                        @endphp
                        <div class="fc-study-overview-metric">
                            <dt>
                                <span class="fc-study-icon" aria-hidden="true">
                                    <i class="bi {{ $metric['icon'] }}"></i>
                                </span>
                                <span>{{ $metric['label'] }}</span>
                            </dt>
                            <dd>{{ $validValue ? number_format($value, 0, ',', '.') : '—' }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </div>
    </section>
@endauth
