@extends('layouts.app')

@section('title', 'Gợi ý - IT Flashcards')
@section('breadcrumb', 'Gợi ý')

@php
    $roadmapStages = [

        [
            'step' => 1,

            'title' => 'Kiến thức IT cơ bản',

            'description' =>
                'Hiểu máy tính, hệ điều hành và thuật ngữ IT.',

            'tags' => [
                'Phần cứng',
                'Hệ điều hành',
                'Thuật ngữ',
            ],

            'keyword' => 'Thuật ngữ IT',
        ],

        [
            'step' => 2,

            'title' => 'Kiến thức lập trình',

            'description' =>
                'Học biến, điều kiện, vòng lặp, hàm và OOP.',

            'tags' => [
                'Cú pháp',
                'PHP',
                'OOP',
            ],

            'keyword' => 'Lập trình',
        ],

        [
            'step' => 3,

            'title' => 'Cơ sở dữ liệu',

            'description' =>
                'Nắm cấu trúc bảng, khóa và truy vấn SQL.',

            'tags' => [
                'SQL',
                'MySQL',
                'ERD',
            ],

            'keyword' => 'Cơ sở dữ liệu',
        ],

        [
            'step' => 4,

            'title' => 'Cấu trúc dữ liệu và thuật toán',

            'description' =>
                'Học cách tổ chức và xử lý dữ liệu.',

            'tags' => [
                'Mảng',
                'Stack',
                'Tìm kiếm',
            ],

            'keyword' => 'Cấu trúc dữ liệu và thuật toán',
        ],

        [
            'step' => 5,

            'title' => 'Mạng máy tính',

            'description' =>
                'Hiểu cách các hệ thống kết nối và trao đổi dữ liệu.',

            'tags' => [
                'TCP/IP',
                'HTTP',
                'DNS',
            ],

            'keyword' => 'Mạng máy tính',
        ],

    ];

    $hasDecksRoute = Route::has('decks.index');
@endphp

@section('content')
<div class="fc-roadmap">
    <header class="fc-roadmap-header">
        <h1 class="fc-roadmap-header__title">Gợi ý</h1>
        <p class="fc-roadmap-header__desc">
            Khám phá kiến thức theo từng giai đoạn, từ cơ bản đến nâng cao.
        </p>
    </header>

    <section class="fc-roadmap-timeline" aria-label="Gợi ý học tập theo từng giai đoạn">
        @foreach ($roadmapStages as $stage)
            <article class="fc-roadmap-item">
                <div class="fc-roadmap-item__marker" aria-hidden="true">
                    <span>{{ $stage['step'] }}</span>
                </div>

                <div class="fc-roadmap-card">
                    <h2 class="fc-roadmap-card__title">{{ $stage['title'] }}</h2>
                    <p class="fc-roadmap-card__desc">{{ $stage['description'] }}</p>

                    <div class="fc-roadmap-card__tags">
                        @foreach ($stage['tags'] as $tag)
                            <span class="fc-roadmap-tag">{{ $tag }}</span>
                        @endforeach
                    </div>

                    <div class="fc-roadmap-card__actions">
                        @if ($hasDecksRoute)
                            <a href="{{ route('decks.index', [
                                        'q' => $stage['keyword']
                                    ]) }}"
                                class="btn btn-sm fc-roadmap-card__btn">
                                Xem Flashcard <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </a>
                        @else
                            <button type="button" class="btn btn-sm fc-roadmap-card__btn" disabled title="Chức năng bộ thẻ đang được cập nhật">
                                Xem Flashcard <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </button>
                        @endif
                    </div>
                </div>
            </article>
        @endforeach
    </section>
</div>
@endsection
