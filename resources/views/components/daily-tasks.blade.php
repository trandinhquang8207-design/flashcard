@props(['daily' => null])

@auth
    @php
        // Cấu hình hiển thị, không chứa chỉ tiêu học tập.
        $tasks = [
            'new_cards' => [
                'label' => 'Học thẻ mới',
                'icon' => 'bi-book',
                'description' => 'Học các Flashcard chưa từng học.',
                'action' => 'Tiếp tục học',
                'button' => 'btn-primary',
                'class' => 'fc-study-task-new',
            ],
            'review_cards' => [
                'label' => 'Ôn tập',
                'icon' => 'bi-arrow-repeat',
                'description' => 'Ôn các Flashcard đến hạn hoặc quá hạn.',
                'action' => 'Ôn ngay',
                'button' => 'btn-outline-primary',
                'class' => 'fc-study-task-review',
            ],
        ];

        $hasGoal = $daily['has_goal'] ?? null;
        $dayCompleted = $daily['is_completed'] ?? null;
        $studyDate = $daily['study_date'] ?? null;
        $validDate = is_string($studyDate)
            && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $studyDate) === 1
            && checkdate((int) substr($studyDate, 5, 2), (int) substr($studyDate, 8, 2), (int) substr($studyDate, 0, 4));
        $validDaily = is_array($daily) && is_bool($hasGoal)
            && is_bool($dayCompleted) && $validDate;        
        $allValid = $validDaily;
        $anyApplicable = false;
        $allDone = true;
    @endphp

    <section class="fc-study-tasks" aria-labelledby="fc-study-tasks-title">
        <header class="fc-study-task-header">
            <h3 id="fc-study-tasks-title" class="fc-study-subtitle">
                Nhiệm vụ hôm nay
            </h3>
            @if ($validDate)
                <p class="fc-study-muted">
                    Ngày học: <time datetime="{{ $studyDate }}">{{ $studyDate }}</time>
                </p>
            @endif
        </header>

        <ul class="fc-study-task-grid list-unstyled mb-0">
            @foreach ($tasks as $key => $item)
                @php
                    $task = $daily[$key] ?? null;
                    $target = $task['target'] ?? null;
                    $completed = $task['completed'] ?? null;
                    $actual = $task['actual_count'] ?? null;
                    $applicable = $task['is_applicable'] ?? null;
                    $done = $task['is_completed'] ?? null;

                    // Chỉ kiểm tra hợp đồng dữ liệu, không quyết định nghiệp vụ.
                    $valid = $validDaily && is_array($task)
                        && is_int($target) && $target >= 0
                        && is_int($completed) && $completed >= 0
                        && is_int($actual) && $actual >= 0
                        && $completed === min($actual, $target)
                        && is_bool($applicable) && $applicable === ($target > 0)
                        && is_bool($done) && $done === ($applicable && $completed === $target)
                        && ($hasGoal || $actual === 0);

                    $allValid = $allValid && $valid;
                    if ($valid && $applicable) {
                        $anyApplicable = true;
                        $allDone = $allDone && $done;
                    }
                @endphp

                <li class="fc-study-task-card {{ $item['class'] }}">
                    <div class="fc-study-intro">
                        <span class="fc-study-icon" aria-hidden="true">
                            <i class="bi {{ $item['icon'] }}"></i>
                        </span>
                        <div>
                            <h4 class="fc-study-task-title">{{ $item['label'] }}</h4>
                            <p class="fc-study-muted">{{ $item['description'] }}</p>
                        </div>
                    </div>

                    @if (!$valid)
                        <p class="fc-study-muted fc-study-task-status">
                            Chưa nhận được dữ liệu nhiệm vụ hợp lệ. Vui lòng tải lại trang.
                        </p>
                    @elseif (!$applicable)
                        <p class="fc-study-task-count">N/A</p>
                        <p class="fc-study-muted fc-study-task-status">
                            Nhiệm vụ không áp dụng hôm nay.
                        </p>
                    @else
                        @php
                            // Chỉ tính số còn lại và phần trăm để trình bày.
                            $remaining = $target - $completed;
                            $percent = (int) floor(100 * $completed / $target);
                        @endphp
                        <div class="fc-study-task-summary">
                            <strong class="fc-study-task-count {{ $done ? 'fc-study-task-done' : '' }}">
                                {{ $completed }}/{{ $target }} thẻ
                            </strong>
                            <span class="fc-study-muted">{{ $percent }}%</span>
                        </div>
                        <progress class="fc-study-task-progress {{ $done ? 'fc-study-task-progress-done' : '' }}"
                                  value="{{ $completed }}" max="{{ $target }}"
                                  aria-label="{{ $item['label'] }}: {{ $completed }} trên {{ $target }} thẻ">
                            {{ $percent }}%
                        </progress>
                        <p class="fc-study-muted fc-study-task-status {{ $done ? 'fc-study-task-done' : '' }}">
                            @if ($done)
                                <i class="bi bi-check-circle" aria-hidden="true"></i>
                                Đã hoàn thành nhiệm vụ.
                            @else
                                Còn {{ $remaining }} thẻ để hoàn thành.
                            @endif
                        </p>
                        @if ($actual > $completed)
                            <p class="fc-study-muted">Thực tế đã thực hiện: {{ $actual }} thẻ.</p>
                        @endif
                        @unless ($done)
                            <div class="fc-study-task-action">

                                <a href="{{ route(
                                        $key === 'new_cards'
                                            ? 'decks.index'
                                            : 'review.index'
                                    ) }}"
                                class="btn {{ $item['button'] }} fc-study-task-button">

                                    {{ $item['action'] }}

                                </a>

                            </div>
                        @endunless
                    @endif
                </li>
            @endforeach
        </ul>

        <p class="fc-study-task-day-state fc-study-muted">
            @if (!$allValid || $dayCompleted !== ($hasGoal && $anyApplicable && $allDone))
                Chưa có dữ liệu mục tiêu hợp lệ. Vui lòng tải lại trang.
            @elseif ($dayCompleted)
                <i class="bi bi-check-circle fc-study-task-done" aria-hidden="true"></i>
                Đã hoàn thành mục tiêu hôm nay.
            @elseif (!$anyApplicable)
                Không có nhiệm vụ áp dụng hôm nay.
            @elseif (!$hasGoal)
                Mục tiêu dự kiến — chưa chốt mục tiêu ngày.
            @else
                Chưa hoàn thành nhiệm vụ hôm nay.
            @endif
        </p>
    </section>
@endauth