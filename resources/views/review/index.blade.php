@extends('layouts.app')

@section('title', 'Ôn tập - IT Flashcards')
@section('breadcrumb', 'Ôn tập')

@php
    // shortcut: fallback dữ liệu minh họa cho giao diện tĩnh, bỏ fallback khi nối ReviewController
    $stats = $stats ?? [
        'due_today' => 6,
        'overdue' => 2,
        'upcoming' => 14,
    ];

    $mission = $mission ?? [
        'reviewed' => 1,
        'target' => 3,
        'streak' => 5,
    ];

    $dueCards = $dueCards ?? [
        ['front' => 'Class và Object', 'deck' => 'PHP OOP', 'type' => 'overdue', 'overdue_days' => 3],
        ['front' => 'Khóa ngoại (Foreign Key)', 'deck' => 'MySQL cơ bản', 'type' => 'overdue', 'overdue_days' => 1],
        ['front' => 'MVC là gì?', 'deck' => 'Laravel MVC', 'type' => 'today', 'overdue_days' => 0],
        ['front' => 'Event Listener', 'deck' => 'JavaScript DOM', 'type' => 'today', 'overdue_days' => 0],
    ];

    $upcoming = $upcoming ?? [
        ['label' => 'Ngày mai', 'count' => 5],
        ['label' => 'Sau 2 ngày', 'count' => 4],
        ['label' => 'Sau 3 ngày', 'count' => 5],
    ];

    $totalDue = (int) $stats['due_today'] + (int) $stats['overdue'];
    $target = max(0, (int) $mission['target']);
    $reviewed = min($target, max(0, (int) $mission['reviewed']));
    $remaining = max(0, $target - $reviewed);
    $percent = $target > 0 ? (int) round(($reviewed / $target) * 100) : 0;
    $maxUpcoming = max(1, collect($upcoming)->max('count') ?? 1);
    $hasDecksRoute = Route::has('decks.index');
    $reviewStartUrl = isset($firstReviewDeckId) && Route::has('study.show')
        ? route('study.show', $firstReviewDeckId)
        : null;
@endphp

@section('content')
<section class="fc-review" aria-labelledby="fc-review-title" data-fc-review>
    <header class="fc-review-header">
        <h1 id="fc-review-title">Ôn tập</h1>
        <p>Củng cố kiến thức đã học và hoàn thành nhiệm vụ mỗi ngày.</p>
    </header>

    {{-- 1. 3 ô thống kê (bấm Đến hạn / Quá hạn để lọc bảng) --}}
    <div class="fc-review-stats" role="group" aria-label="Thống kê thẻ ôn tập">
        <button type="button" class="fc-review-stat fc-review-stat--today" data-review-filter="today" aria-pressed="false">
            <span class="fc-review-stat__top">
                <span class="fc-review-stat__icon" aria-hidden="true"><i class="bi bi-clock"></i></span>
                <span class="fc-review-stat__hint" data-default-hint="Bấm để lọc">Bấm để lọc</span>
            </span>
            <span class="fc-review-stat__label">Đến hạn hôm nay</span>
            <strong class="fc-review-stat__value">{{ number_format($stats['due_today'], 0, ',', '.') }}</strong>
        </button>

        <button type="button" class="fc-review-stat fc-review-stat--overdue" data-review-filter="overdue" aria-pressed="false">
            <span class="fc-review-stat__top">
                <span class="fc-review-stat__icon" aria-hidden="true"><i class="bi bi-exclamation-circle"></i></span>
                <span class="fc-review-stat__hint" data-default-hint="Ưu tiên ôn trước">Ưu tiên ôn trước</span>
            </span>
            <span class="fc-review-stat__label">Quá hạn</span>
            <strong class="fc-review-stat__value">{{ number_format($stats['overdue'], 0, ',', '.') }}</strong>
        </button>

        <div class="fc-review-stat fc-review-stat--upcoming">
            <span class="fc-review-stat__top">
                <span class="fc-review-stat__icon" aria-hidden="true"><i class="bi bi-calendar3"></i></span>
                <span class="fc-review-stat__hint">Trong 3 ngày tới</span>
            </span>
            <span class="fc-review-stat__label">Sắp đến hạn</span>
            <strong class="fc-review-stat__value">{{ number_format($stats['upcoming'], 0, ',', '.') }}</strong>
        </div>
    </div>

    {{-- 2. Nhiệm vụ ôn tập hôm nay (4 trạng thái: trống / chưa bắt đầu / đang làm / hoàn thành) --}}
    @if ($target === 0 && $totalDue === 0)
        <section class="fc-review-card fc-review-empty" aria-labelledby="fc-review-mission-title">
            <div class="fc-review-empty__info">
                <span class="fc-review-empty__icon" aria-hidden="true"><i class="bi bi-check2-lg"></i></span>
                <div>
                    <h2 id="fc-review-mission-title" class="fc-review-card__title">Hôm nay không có thẻ nào cần ôn tập</h2>
                    <p class="fc-review-card__sub">Bạn đã xử lý hết thẻ đến hạn. Hãy học bộ thẻ mới để tích lũy thêm kiến thức!</p>
                </div>
            </div>
            @if ($hasDecksRoute)
                <a href="{{ route('decks.index') }}" class="btn fc-review-btn fc-review-btn--outline">
                    Khám phá Flashcard <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            @else
                <button type="button" class="btn fc-review-btn fc-review-btn--outline" disabled>
                    Khám phá Flashcard <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </button>
            @endif
        </section>
    @else
        @php
            $isDone = $target > 0 && $reviewed >= $target;
            $isInProgress = !$isDone && $reviewed > 0;
        @endphp
        <section class="fc-review-card {{ $isDone ? 'fc-review-card--done' : '' }}" aria-labelledby="fc-review-mission-title">
            <div class="fc-review-mission__head">
                <div class="fc-review-mission__title-group">
                    <h2 id="fc-review-mission-title" class="fc-review-card__title">Nhiệm vụ ôn tập hôm nay</h2>
                    @if ($isDone)
                        <span class="fc-review-badge fc-review-badge--done">Hoàn thành</span>
                    @elseif ($isInProgress)
                        <span class="fc-review-badge fc-review-badge--progress">Đang làm dở</span>
                    @else
                        <span class="fc-review-badge fc-review-badge--idle">Chưa bắt đầu</span>
                    @endif
                </div>
                <strong class="fc-review-mission__count {{ $isDone ? 'text-success' : '' }}">{{ $reviewed }}/{{ $target }} thẻ</strong>
            </div>

            <div class="fc-review-progress" role="progressbar" aria-label="Tiến độ nhiệm vụ ôn tập" aria-valuenow="{{ $reviewed }}" aria-valuemin="0" aria-valuemax="{{ $target }}">
                <div class="fc-review-progress__fill {{ $isDone ? 'fc-review-progress__fill--done' : '' }}" style="width: {{ $percent }}%"></div>
            </div>

            <div class="fc-review-mission__foot">
                <p class="fc-review-card__sub {{ $isDone ? 'fc-review-card__sub--done' : '' }}">
                    @if ($isDone)
                        Tuyệt vời! Bạn đã hoàn thành mục tiêu ôn tập hôm nay.
                    @else
                        Còn {{ $remaining }} thẻ để hoàn thành nhiệm vụ{{ !empty($mission['streak']) ? ' · Giữ chuỗi Streak ' . $mission['streak'] . ' ngày' : '' }}
                    @endif
                </p>

                @php
                    $ctaLabel = $isDone ? 'Ôn thêm thẻ' : ($isInProgress ? 'Tiếp tục ôn' : 'Bắt đầu ôn');
                    $btnClass = $isDone ? 'fc-review-btn--outline' : 'fc-review-btn--primary';
                @endphp
                @if ($reviewStartUrl)
                    <a href="{{ $reviewStartUrl }}" class="btn fc-review-btn {{ $btnClass }}">
                        {{ $ctaLabel }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </a>
                @else
                    <button type="button" class="btn fc-review-btn {{ $btnClass }}" disabled title="Màn hình lật thẻ ôn tập đang được cập nhật">
                        {{ $ctaLabel }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </button>
                @endif
            </div>
        </section>
    @endif

    {{-- 3. Bảng Thẻ cần ôn + bộ lọc nhanh tại chỗ --}}
    <section class="fc-review-card" aria-labelledby="fc-review-table-title">
        <div class="fc-review-table__head">
            <h2 id="fc-review-table-title" class="fc-review-card__title">Thẻ cần ôn</h2>
            <div class="fc-review-chips" role="group" aria-label="Lọc danh sách thẻ cần ôn">
                <button type="button" class="fc-review-chip is-active" data-review-chip="all" aria-pressed="true">
                    Tất cả ({{ $totalDue }})
                </button>
                <button type="button" class="fc-review-chip" data-review-chip="overdue" aria-pressed="false">
                    Quá hạn ({{ $stats['overdue'] }})
                </button>
                <button type="button" class="fc-review-chip" data-review-chip="today" aria-pressed="false">
                    Hôm nay ({{ $stats['due_today'] }})
                </button>
            </div>
        </div>

        @if (empty($dueCards))
            <p class="fc-review-note">Không có thẻ nào trong danh sách cần ôn.</p>
        @else
            <div class="table-responsive">
                <table class="fc-review-table">
                    <thead>
                        <tr>
                            <th scope="col">Thẻ học</th>
                            <th scope="col">Bộ thẻ</th>
                            <th scope="col">Tình trạng</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($dueCards as $card)
                            @php $isOverdue = ($card['type'] ?? '') === 'overdue'; @endphp
                            <tr data-review-row="{{ $isOverdue ? 'overdue' : 'today' }}">
                                <td class="fc-review-table__card">{{ $card['front'] }}</td>
                                <td class="fc-review-table__deck">{{ $card['deck'] }}</td>
                                <td>
                                    @if ($isOverdue)
                                        <span class="fc-review-badge fc-review-badge--overdue">
                                            {{ ($card['overdue_days'] ?? 0) > 0 ? 'Quá hạn ' . (int) $card['overdue_days'] . ' ngày' : 'Quá hạn' }}
                                        </span>
                                    @else
                                        <span class="fc-review-badge fc-review-badge--today">Hôm nay</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="fc-review-note" data-review-empty hidden>Không có thẻ nào khớp bộ lọc đang chọn.</p>
            <p class="fc-review-note" data-review-caption data-total-due="{{ $totalDue }}">Hiển thị {{ count($dueCards) }}/{{ $totalDue }} thẻ cần ôn · Tự động ưu tiên thẻ quá hạn lâu nhất lên trước.</p>
        @endif
    </section>

    {{-- 4. Lịch ôn sắp tới có thanh tỉ lệ --}}
    <section class="fc-review-card" aria-labelledby="fc-review-upcoming-title">
        <div class="fc-review-upcoming__head">
            <h2 id="fc-review-upcoming-title" class="fc-review-card__title">Lịch ôn sắp tới</h2>
            <span class="fc-review-upcoming__sum">Tổng {{ number_format($stats['upcoming'], 0, ',', '.') }} thẻ trong 3 ngày tới</span>
        </div>

        <ul class="fc-review-upcoming">
            @foreach ($upcoming as $day)
                @php
                    $dayCount = max(0, (int) ($day['count'] ?? 0));
                    $barWidth = $dayCount > 0 ? max(8, (int) round(($dayCount / $maxUpcoming) * 100)) : 0;
                @endphp
                <li class="fc-review-upcoming__row">
                    <span class="fc-review-upcoming__day">{{ $day['label'] }}</span>
                    <span class="fc-review-upcoming__track" aria-hidden="true">
                        <span class="fc-review-upcoming__bar" style="width: {{ $barWidth }}%"></span>
                    </span>
                    <strong class="fc-review-upcoming__count">{{ number_format($dayCount, 0, ',', '.') }} thẻ</strong>
                </li>
            @endforeach
        </ul>
    </section>
</section>
@endsection
