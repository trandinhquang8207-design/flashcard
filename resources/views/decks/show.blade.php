@extends('layouts.app')

@section('title')
    {{ $deck->title }} - IT Flashcards
@endsection

@section('breadcrumb', 'Chi tiết bộ thẻ')

@section('content')

@php
    // Thông tin danh mục.
    $category = $deck->category?->name
        ?? 'Chưa phân loại';

    // Dữ liệu thống kê tiến độ.
    $metrics = [
        ['Đã học', $learned, 'var(--bs-primary)'],
        ['Đã thuộc', $known, 'var(--bs-success)'],
        ['Chưa thuộc', $unknown, '#bf5200'],
    ];

    // Nhãn trạng thái của từng thẻ.
    $labels = [

        'known' => [
            'Đã thuộc',
            'text-bg-success'
        ],

        'unknown' => [
            'Chưa thuộc',
            'text-bg-warning'
        ],

        'new' => [
            'Chưa học',
            'text-bg-light'
        ],

        'needs_review' => [
            'Cần kiểm tra',
            'text-bg-secondary'
        ],

    ];
@endphp

<div class="fc-catalog d-grid gap-4">

    {{-- 1. Tiêu đề trang --}}
    <header>

        <h1 class="h4 fw-bold">
            {{ $deck->title }}
        </h1>

        <nav class="small text-secondary"
             aria-label="Đường dẫn bộ thẻ">

            <a href="{{ $backUrl }}">
                Flashcard
            </a>

            / {{ $category }} / Chi tiết bộ thẻ

        </nav>

    </header>


    {{-- 2. Giới thiệu bộ thẻ --}}
    <section class="fc-box">

        <h2 class="h5 fw-semibold">

            <i class="bi bi-code-slash text-primary"
               aria-hidden="true"></i>

            {{ $deck->title }}

        </h2>

        <p class="text-secondary">
            {{ $deck->description }}
        </p>

        <div class="d-flex align-items-center
                    flex-wrap gap-2">

            {{-- Số lượng thẻ --}}
            <span class="fc-tag">
                {{ $cards->count() }} thẻ
            </span>

            {{-- Danh mục --}}
            <span class="fc-tag">
                {{ $category }}
            </span>

            {{-- Chỉ bắt đầu học nếu bộ thẻ có câu hỏi --}}
            @if ($cards->isNotEmpty())

                <a class="btn btn-primary ms-sm-auto"

                href="{{ route('study.show', [
                    'deck' => $deck
                ] + request()->only([
                    'q',
                    'category',
                    'page'
                ])) }}">

                    {{ $learned ? 'Tiếp tục học' : 'Bắt đầu học' }} →

                </a>

            @else

                {{-- Bộ thẻ chưa có câu hỏi --}}
                <button type="button"
                        class="btn btn-primary ms-sm-auto"
                        disabled>

                    Bắt đầu học →

                </button>

            @endif

        </div>

    </section>


    {{-- 3. Tiến độ bộ thẻ --}}
    <section>

        <h2 class="h5 fw-semibold mb-3">
            Tiến độ bộ thẻ
        </h2>

        <div class="row g-2">

            @foreach ($metrics as [$name, $value, $color])

                <div class="col-4">

                    <div class="fc-box h-100 text-center">

                        <div class="small">
                            {{ $name }}
                        </div>

                        <strong class="fs-4"
                                style="color: {{ $color }}">

                            {{ $value }}

                        </strong>

                    </div>

                </div>

            @endforeach

        </div>

    </section>


    {{-- 4. Danh sách câu hỏi --}}
    <section class="fc-box">

        <h2 class="h5 fw-semibold mb-3">
            Nội dung bộ thẻ
        </h2>

        <table class="table table-sm align-middle mb-0">

            <thead>

                <tr>
                    <th class="text-nowrap">STT</th>
                    <th>Câu hỏi</th>
                    <th class="text-nowrap">Trạng thái</th>
                </tr>

            </thead>

            <tbody>

                @forelse ($cards as $card)

                    @php
                        // Chưa có tiến độ thì mặc định
                        // trạng thái là chưa học.
                        [$label, $class] = $labels[
                            $states->get($card->id, 'new')
                        ];
                    @endphp

                    <tr>

                        {{-- Số thứ tự --}}
                        <td>
                            {{ $loop->iteration }}
                        </td>

                        {{-- Nội dung câu hỏi --}}
                        <td>
                            {{ $card->front_text }}
                        </td>

                        {{-- Trạng thái học tập --}}
                        <td>

                            <span class="badge {{ $class }}">
                                {{ $label }}
                            </span>

                        </td>

                    </tr>

                @empty

                    {{-- Bộ thẻ chưa có câu hỏi --}}
                    <tr>
                        <td colspan="3">
                            Bộ thẻ này chưa có câu hỏi.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </section>


    {{-- 5. Quay về danh sách Flashcard --}}
    <div>

        <a class="btn btn-outline-primary"
           href="{{ $backUrl }}">

            ← Quay lại Flashcard

        </a>

    </div>

</div>

@endsection