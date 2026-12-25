@extends('welcome')

@section('body-class', 'app-layout')

@php
    $adminNav = [
        ['label' => 'Trang chủ', 'icon' => 'bi-grid', 'route' => 'admin.dashboard', 'active' => 'admin.dashboard'],
        ['label' => 'Danh mục', 'icon' => 'bi-folder', 'route' => 'admin.categories.index', 'active' => 'admin.categories.*'],
        ['label' => 'Bộ thẻ', 'icon' => 'bi-collection', 'route' => 'admin.decks.index', 'active' => 'admin.decks.*'],
        ['label' => 'Thẻ học', 'icon' => 'bi-card-text', 'route' => 'admin.cards.index', 'active' => 'admin.cards.*'],
    ];
@endphp

@section('body')
    <div class="app-wrapper">
        <aside class="app-sidebar">
            <a href="{{ route('admin.dashboard') }}" class="app-brand" aria-label="IT Flashcard - Quản trị">
                <i class="bi bi-layers" aria-hidden="true"></i>
                <span class="sidebar-label">IT Flashcard</span>
            </a>

            <nav class="sidebar-menu" aria-label="Menu quản trị">
                <ul class="sidebar-list">
                    @foreach ($adminNav as $item)
                        @php $isActive = request()->routeIs($item['active']); @endphp
                        <li class="sidebar-item">
                            <a href="{{ route($item['route']) }}"
                               class="sidebar-link {{ $isActive ? 'active' : '' }}"
                               aria-label="{{ $item['label'] }}"
                               title="{{ $item['label'] }}"
                               @if ($isActive) aria-current="page" @endif>
                                <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>
                                <span class="sidebar-label">{{ $item['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        </aside>

        <div class="app-content">
            @include('partials.topbar')

            <main id="main-content" class="app-main">
                <div class="fc-admin-page">
                    @if (session('status'))
                        <div class="alert alert-success alert-dismissible fade show fc-admin-alert" role="alert">
                            <i class="bi bi-check-circle me-1" aria-hidden="true"></i>{{ session('status') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show fc-admin-alert" role="alert">
                            <i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>{{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
                        </div>
                    @endif

                    @yield('content')
                </div>
            </main>
        </div>
    </div>
@endsection
