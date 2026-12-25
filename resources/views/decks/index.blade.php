@extends('layouts.app')

@section('title', 'Flashcard - IT Flashcards')
@section('breadcrumb', 'Flashcard')

@section('content')

@php
    // Đổi danh mục vẫn giữ từ khóa và quay về trang đầu.
    $search = $keyword === '' ? [] : ['q' => $keyword];
@endphp

<div class="fc-catalog d-grid gap-4">

    {{-- Thông báo khi không còn thẻ mới --}}
    @if (session('study_note'))

        <p class="alert alert-info"
           role="status">

            {{ session('study_note') }}

        </p>

    @endif

    {{-- 1. Tiêu đề trang Flashcard --}}
    <header>
        <h1 class="h4 fw-bold mb-1">
            Flashcard
        </h1>

        <p class="mb-0 text-secondary">
            Chọn chủ đề và bắt đầu khám phá kiến thức IT.
        </p>
    </header>


    {{-- 2. Thanh tìm kiếm bộ thẻ --}}
    <form class="fc-box d-flex gap-2"
          method="GET"
          action="{{ route('decks.index') }}"
          role="search">

        {{-- Giữ danh mục đang chọn khi tìm kiếm --}}
        @if ($categoryId !== null)
            <input type="hidden"
                   name="category"
                   value="{{ $categoryId }}">
        @endif

        <input class="form-control"
               type="search"
               name="q"
               maxlength="100"
               value="{{ $keyword }}"
               aria-label="Tìm bộ thẻ"
               placeholder="Tìm bộ thẻ…">

        <button class="btn btn-primary text-nowrap"
                type="submit">
            Tìm kiếm
        </button>

    </form>


    {{-- 3. Hiển thị lỗi Validation --}}
    @if ($errors->any())
        <div class="alert alert-warning mb-0"
             role="alert">

            Tham số tìm kiếm không hợp lệ.
            Vui lòng chọn lại bộ lọc.

        </div>
    @endif


    {{-- 4. Danh mục kiến thức --}}
    <section>

        <h2 class="h5 fw-semibold mb-3">
            Danh mục kiến thức
        </h2>

        <div class="fc-topics">

            @forelse ($categories as $category)

                <a class="fc-box fc-topic"
                   href="{{ route('decks.index', $search + [
                       'category' => $category->id
                   ]) }}#bo-the"

                   @if ($categoryId === $category->id)
                       aria-current="true"
                   @endif>

                    {{-- Biểu tượng danh mục --}}
                    <i class="bi bi-collection"
                       aria-hidden="true"></i>

                    {{-- Tên danh mục --}}
                    <h3 class="h6 fw-semibold mb-0">
                        {{ $category->name }}
                    </h3>

                    {{-- Mô tả danh mục --}}
                    <span class="small text-secondary">
                        {{ $category->description }}
                    </span>

                    {{-- Số bộ thẻ hợp lệ trong danh mục --}}
                    <span class="mt-auto small fw-semibold">

                        {{ $category->decks_count }} bộ thẻ

                        <i class="bi bi-arrow-right ms-1"
                           aria-hidden="true"></i>

                    </span>

                </a>

            @empty

                <p class="mb-0 text-secondary">

                    {{ $keyword !== ''
                        ? 'Không có danh mục phù hợp.'
                        : 'Chưa có danh mục kiến thức.' }}

                </p>

            @endforelse

        </div>

    </section>


    {{-- 5. Danh sách bộ thẻ --}}
    <section id="bo-the">

        <h2 class="h5 fw-semibold mb-3">
            Danh sách bộ thẻ
        </h2>


        {{-- 5.1. Bộ lọc theo danh mục --}}
        <nav class="d-flex flex-wrap gap-2 mb-3"
             aria-label="Lọc theo danh mục">

            {{-- Bỏ điều kiện lọc danh mục --}}
            <a class="btn btn-sm btn-outline-primary
                      {{ $categoryId === null ? 'active' : '' }}"

               href="{{ route('decks.index', $search) }}#bo-the"

               @if ($categoryId === null)
                   aria-current="true"
               @endif>

                Tất cả

            </a>


            {{-- Hiển thị các danh mục từ Database --}}
            @foreach ($categories as $category)

                <a class="btn btn-sm btn-outline-primary
                          {{ $categoryId === $category->id
                              ? 'active'
                              : '' }}"

                   href="{{ route('decks.index', $search + [
                       'category' => $category->id
                   ]) }}#bo-the"

                   @if ($categoryId === $category->id)
                       aria-current="true"
                   @endif>

                    {{ $category->name }}

                </a>

            @endforeach

        </nav>


        {{-- 5.2. Lưới bộ thẻ --}}
        <div class="fc-decks">

            @forelse ($decks as $deck)

                <article class="fc-box d-flex flex-column gap-2">

                    {{-- Nhãn danh mục --}}
                    <span class="fc-tag small">
                        {{ $deck->category?->name
                            ?? 'Chưa phân loại' }}
                    </span>

                    {{-- Tên bộ thẻ --}}
                    <h3 class="h6 fw-semibold mb-0">
                        {{ $deck->title }}
                    </h3>

                    <div class="mt-auto d-flex flex-wrap
                                align-items-center
                                justify-content-between gap-2">

                        {{-- Số lượng thẻ --}}
                        <span class="small text-secondary">
                            {{ $deck->cards_count }} thẻ
                        </span>

                        {{-- Mở chi tiết và giữ lại bộ lọc hiện tại --}}
                        <a class="btn btn-sm btn-outline-primary"
                        href="{{ route('decks.show', [
                            'deck' => $deck
                        ] + request()->only([
                            'q',
                            'category',
                            'page'
                        ])) }}"
                        aria-label="Xem chi tiết {{ $deck->title }}">

                            Xem chi tiết

                        </a>

                    </div>

                </article>

            @empty

                {{-- Xử lý trường hợp danh sách bộ thẻ trống --}}
                <div class="fc-box text-center">

                    @if (
                        $keyword !== ''
                        || $categoryId !== null
                    )

                        Không tìm thấy bộ thẻ phù hợp.

                    @else

                        Chưa có bộ thẻ được xuất bản.

                    @endif

                </div>

            @endforelse

        </div>


        <div class="d-flex flex-wrap gap-2
                    justify-content-between my-3 small">
            <span class="text-secondary">
                @if($decks->total() > 0)
                    Hiển thị
                    {{ $decks->firstItem() }}-{{ $decks->lastItem() }}
                    trong {{ $decks->total() }} bộ thẻ
                
                @else
                    0 bộ thẻ
                @endif
            </span>

            <!-- Chỉ hiển thị khi người dùng đang tìm kiếm hoặc lọc -->
            @if($keyword !== '' || $categoryId !== null)
                <a href="{{ route('decks.index') }}">
                    Xóa tất cả bộ lọc
                </a>
            @endif
            
        </div>


        {{-- 5.3. Phân trang bộ thẻ --}}
        @if ($decks->hasPages() && $decks->isNotEmpty())

            <nav class="d-flex flex-wrap
                        justify-content-center
                        align-items-center gap-3 mt-3"

                 aria-label="Phân trang bộ thẻ">

                {{-- Trang trước --}}
                @if ($decks->previousPageUrl())

                    <a href="{{ $decks->previousPageUrl() }}#bo-the"
                       rel="prev">

                        Trang trước

                    </a>

                @endif


                {{-- Trang hiện tại --}}
                <span>
                    Trang {{ $decks->currentPage() }}
                    / {{ $decks->lastPage() }}
                </span>


                {{-- Trang tiếp theo --}}
                @if ($decks->nextPageUrl())

                    <a href="{{ $decks->nextPageUrl() }}#bo-the"
                       rel="next">

                        Trang sau

                    </a>

                @endif

            </nav>

        @endif

    </section>

</div>

@endsection