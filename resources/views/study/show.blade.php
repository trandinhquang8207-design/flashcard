@extends('layouts.app')

@section('title', $title . ' - IT Flashcards')
@section('breadcrumb', $title)

@section('content')

<div id="fc-study"
     class="fc-catalog d-grid gap-3"
     data-date="{{ $expectedStudyDate }}">

    {{-- 1. Tiêu đề trang học --}}
    <header>

        <h1 class="h4 fw-bold">
            {{ $title }}
        </h1>

        <div class="d-flex justify-content-between gap-2">

            <span id="study-deck">
                {{ $deckName }}
            </span>

            <span id="study-position"
                  class="text-nowrap">
            </span>

        </div>

    </header>

    @if (count($cards) > 0)

        {{-- 2. Thanh tiến độ vị trí thẻ --}}
        <div id="study-progress-bar"
             class="progress"
             role="progressbar"
             aria-label="Vị trí thẻ"
             aria-valuemin="0"
             aria-valuemax="{{ count($cards) }}"
             aria-valuenow="1">

            <div class="progress-bar"></div>

        </div>


        {{-- 3. Danh sách các thẻ học --}}
        @foreach ($cards as $card)

            <section class="fc-box study-card text-center"

                    data-url="{{ route('study.evaluate', [
                        'card' => $card['id']
                    ]) }}"

                    data-deck="{{ $card['deck'] ?? $deckName }}"

                    data-scheduled="{{ $card['next_date'] ?? '' }}"

                    data-type="{{ $card['type'] }}"

                    data-eligible="{{ $card['can_evaluate'] ? '1' : '0' }}"

                    @if (!$loop->first) hidden @endif>

                {{-- Nút lật thẻ --}}
                <button type="button"
                        class="study-flip btn w-100"
                        aria-pressed="false"
                        disabled>

                    @foreach ([
                        'front' => 'MẶT TRƯỚC — CÂU HỎI',
                        'back' => 'MẶT SAU — ĐÁP ÁN'
                    ] as $side => $label)

                        <span class="study-face"
                              data-side="{{ $side }}"

                              @if ($side === 'back')
                                  hidden
                              @endif>

                            {{-- Tiêu đề mặt thẻ --}}
                            <span class="d-block small
                                         text-secondary mb-3">
                                {{ $label }}
                            </span>

                            {{-- Nội dung câu hỏi hoặc đáp án --}}
                            <span class="study-text">{{ $card[$side . '_text'] }}</span>

                            @php
                                // Chỉ chấp nhận đường dẫn ảnh tương đối
                                // thuộc public disk.
                                $image = $card[
                                    $side . '_image'
                                ] ?? '';

                                $validImage = preg_match(
                                    '~\A(?:[a-zA-Z0-9_-]+/)*[a-zA-Z0-9_.-]+\.(png|jpe?g|webp|gif)\z~i',
                                    $image
                                ) && !str_contains($image, '..');
                            @endphp

                            @if ($validImage)

                                <img class="study-image"
                                     src="{{ asset('storage/' . $image) }}"
                                     alt="Ảnh minh họa {{ $label }}"
                                     loading="lazy">

                            @endif

                        </span>

                    @endforeach

                    <span class="d-block small
                                 text-secondary mt-3">
                        Nhấn để lật thẻ
                    </span>

                </button>

            </section>

        @endforeach


        {{-- 4. Điều hướng thẻ --}}
        <div class="d-flex justify-content-between
                    align-items-center gap-2 flex-wrap">

            <button id="study-prev"
                    class="btn btn-outline-primary"
                    type="button"
                    disabled>

                ← Thẻ trước

            </button>

            <span id="study-counter"
                  aria-live="polite">
            </span>

            <button id="study-next"
                    class="btn btn-primary"
                    type="button"
                    disabled>

                Thẻ tiếp theo →

            </button>

        </div>


        {{-- 5. Khu vực đánh giá --}}
        <section class="fc-box">

            <p id="study-hint"
               class="mb-0"
               role="status">

                Lật thẻ để hiển thị các nút đánh giá.

            </p>

            {{-- Ẩn đánh giá cho đến khi lật thẻ --}}
            <div id="study-rating"
                 class="mt-3"
                 hidden>

                <h2 class="h6 text-center mb-3">
                    Bạn ghi nhớ thẻ này như thế nào?
                </h2>

                <div class="row g-3">

                    @foreach ([
                        'unknown' => [
                            'Chưa thuộc', 'danger', [3, 2, 1]
                        ],

                        'known' => [
                            'Đã thuộc', 'success', [7, 5, 1]
                        ]

                    ] as $status => [$name, $color, $days])

                        <div class="col-12 col-sm-6">

                            {{-- Tên nhóm đánh giá --}}
                            <h3 class="h6 text-{{ $color }}">
                                {{ $name }}
                            </h3>

                            <div class="row g-2">

                                @foreach ([
                                    'easy' => 'Dễ',
                                    'medium' => 'Vừa',
                                    'hard' => 'Khó'
                                ] as $difficulty => $label)

                                    <div class="col-4 text-center">

                                        <button type="button"

                                                class="btn
                                                btn-outline-{{ $color }}
                                                w-100 study-rate"

                                                data-status="{{ $status }}"

                                                data-difficulty="{{ $difficulty }}"

                                                disabled>

                                            {{ $label }}

                                        </button>

                                        <small class="text-secondary">
                                            {{ $days[$loop->index] }} ngày
                                        </small>

                                    </div>

                                @endforeach

                            </div>

                        </div>

                    @endforeach

                </div>

            </div>


            {{-- Hiển thị thông báo khi có lỗi AJAX --}}
            <p id="study-error"
               class="text-danger mt-2 mb-0"
               role="alert"
               hidden>
            </p>

            <button id="study-reload"
                    class="btn btn-outline-primary mt-2"
                    type="button"
                    hidden>

                Tải lại phiên học

            </button>

        </section>

        <noscript>
            Vui lòng bật JavaScript để học Flashcard.
        </noscript>

    @else

        {{-- Xử lý bộ thẻ chưa có câu hỏi --}}
        <div class="fc-box">
            {{ $newOnly
                ? 'Bộ này không còn thẻ mới.'
                : 'Bộ thẻ này chưa có câu hỏi.' }}

        </div>

    @endif


    {{-- 6. Điều hướng và thoát phiên học --}}
    <div>

        {{-- Tiếp tục học bộ khác còn thẻ mới --}}
        @if ($newOnly)

            <a class="btn btn-primary"

               href="{{ route('study.new') }}"

               id="study-more"

               @if (count($cards)) hidden @endif>

                Tiếp tục học thẻ mới

            </a>

        @endif


        {{-- Nút thoát phiên học --}}
        <a id="study-exit"

           class="btn btn-outline-secondary"

           href="{{ $exitUrl }}">

            Thoát phiên học

        </a>

    </div>

</div>

@endsection