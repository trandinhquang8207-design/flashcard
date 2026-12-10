@extends('layouts.app')

@section('title', 'Lộ trình IT - IT Flashcards')
@section('breadcrumb', 'Lộ trình IT')

@php
    $roadmapStages = [
        [
            'step' => '01',
            'title' => 'Thuật ngữ IT & Nền tảng',
            'icon' => 'bi-book',
            'duration' => 'Tuần 1 - 2',
            'description' => 'Làm quen với các khái niệm, từ viết tắt và thuật ngữ cốt lõi trong ngành Công nghệ Thông tin.',
            'topics' => [
                'Hệ điều hành, phần cứng và kiến trúc máy tính cơ bản',
                'Các thuật ngữ Web, API, Client - Server',
                'Quy trình phát triển phần mềm & Git cơ bản',
            ],
        ],
        [
            'step' => '02',
            'title' => 'Lập trình căn bản & OOP',
            'icon' => 'bi-code-slash',
            'duration' => 'Tuần 3 - 5',
            'description' => 'Nắm vững tư duy lập trình, cấu trúc điều khiển và lập trình hướng đối tượng (OOP).',
            'topics' => [
                'Biến, kiểu dữ liệu, vòng lặp, hàm và xử lý lỗi',
                '4 tính chất OOP: Đóng gói, Kế thừa, Đa hình, Trừu tượng',
                'Clean Code & nguyên lý SOLID cơ bản',
            ],
        ],
        [
            'step' => '03',
            'title' => 'Cơ sở dữ liệu (SQL & Thiết kế)',
            'icon' => 'bi-database',
            'duration' => 'Tuần 6 - 7',
            'description' => 'Hiểu cách thiết kế bảng, chuẩn hóa dữ liệu và viết truy vấn SQL hiệu quả.',
            'topics' => [
                'Mô hình ERD, khóa chính (PK), khóa ngoại (FK)',
                'Truy vấn SELECT, JOIN, GROUP BY, HAVING',
                'Index, Transaction và tối ưu truy vấn cơ bản',
            ],
        ],
        [
            'step' => '04',
            'title' => 'Mạng máy tính',
            'icon' => 'bi-wifi',
            'duration' => 'Tuần 8 - 9',
            'description' => 'Nắm rõ cách dữ liệu di chuyển trên Internet và các giao thức web phổ biến.',
            'topics' => [
                'Mô hình OSI & TCP/IP',
                'HTTP/HTTPS, DNS, IP, Subnetting cơ bản',
                'Bảo mật web cơ bản: CORS, Session, Cookie, TLS',
            ],
        ],
        [
            'step' => '05',
            'title' => 'Cấu trúc dữ liệu & Thuật toán',
            'icon' => 'bi-diagram-2',
            'duration' => 'Tuần 10 - 12',
            'description' => 'Rèn luyện tư duy giải quyết vấn đề và đánh giá độ phức tạp thuật toán.',
            'topics' => [
                'Độ phức tạp Big-O (Time & Space Complexity)',
                'Array, Linked List, Stack, Queue, Hash Table',
                'Tìm kiếm, sắp xếp, đệ quy và cây/đồ thị cơ bản',
            ],
        ],
    ];

    $hasDecksRoute = Route::has('decks.index');
@endphp

@section('content')
<div class="fc-roadmap">
    <section class="fc-roadmap-header">
        <div class="fc-roadmap-header__badge">
            <i class="bi bi-diagram-3" aria-hidden="true"></i>
            <span>Lộ trình học tập</span>
        </div>
        <h1 class="fc-roadmap-header__title">Lộ trình học IT với Flashcards</h1>
        <p class="fc-roadmap-header__desc">
            Hệ thống kiến thức Công nghệ Thông tin theo 5 chặng từ nền tảng đến nâng cao. Ôn tập đều đặn mỗi ngày để ghi nhớ lâu dài.
        </p>
    </section>

    <section class="fc-roadmap-timeline" aria-label="Các chặng học IT">
        @foreach ($roadmapStages as $stage)
            <article class="fc-roadmap-card">
                <div class="fc-roadmap-card__step" aria-hidden="true">
                    <span>{{ $stage['step'] }}</span>
                </div>

                <div class="fc-roadmap-card__body">
                    <div class="fc-roadmap-card__top">
                        <div class="fc-roadmap-card__title-wrap">
                            <span class="fc-roadmap-card__icon" aria-hidden="true">
                                <i class="bi {{ $stage['icon'] }}"></i>
                            </span>
                            <div>
                                <h2 class="fc-roadmap-card__title">{{ $stage['title'] }}</h2>
                                <span class="fc-roadmap-card__duration">
                                    <i class="bi bi-clock" aria-hidden="true"></i>
                                    {{ $stage['duration'] }}
                                </span>
                            </div>
                        </div>

                        @if ($hasDecksRoute)
                            <a href="{{ route('decks.index') }}" class="btn btn-sm fc-roadmap-card__btn">
                                Học chặng này <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </a>
                        @else
                            <button type="button" class="btn btn-sm fc-roadmap-card__btn" disabled title="Chức năng bộ thẻ đang được cập nhật">
                                Sắp ra mắt <i class="bi bi-lock" aria-hidden="true"></i>
                            </button>
                        @endif
                    </div>

                    <p class="fc-roadmap-card__desc">{{ $stage['description'] }}</p>

                    <ul class="fc-roadmap-card__topics">
                        @foreach ($stage['topics'] as $topic)
                            <li>
                                <i class="bi bi-check2-circle" aria-hidden="true"></i>
                                <span>{{ $topic }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </article>
        @endforeach
    </section>
</div>
@endsection
