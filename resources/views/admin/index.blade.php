@extends('welcome')

@section('title', 'Quản trị - IT Flashcards')

@section('body')

{{-- Giao diện admin tạm thời. --}}

    <main class="container py-5">
        <h1 class="h3 mb-3">
            Quản trị IT Flashcards
        </h1>

        <p>
            Xin chào {{ auth()->user()->name }}.
        </p>

        <p>
            Các chức năng quản lý danh mục,
            bộ thẻ và thẻ học sẽ được triển khai
            tại giai đoạn R1-08.
        </p>

        {{-- Form đăng nhập dùng chung --}}
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-outline-primary">
                <i class="bi bi-box-arrow-right"></i>
                Đăng xuất
            </button>
        </form>
    </main>

@endsection