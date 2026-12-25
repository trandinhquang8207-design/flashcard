@extends('layouts.admin')

@section('title', 'Quản trị - IT Flashcards')
@section('breadcrumb', 'Quản trị')

@section('content')
    <div class="fc-admin-head">
        <div>
            <h1>Quản trị nội dung</h1>
            <p>Khu vực dành riêng cho quản trị viên hệ thống IT Flashcard.</p>
        </div>
        <a href="{{ route('admin.decks.create') }}" class="btn btn-primary btn-sm px-3 py-2">
            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Thêm bộ thẻ mới
        </a>
    </div>

    <section class="fc-admin-stats" aria-label="Thống kê kho nội dung">
        <a href="{{ route('admin.categories.index') }}" class="fc-admin-stat">
            <span class="fc-admin-stat__icon" aria-hidden="true"><i class="bi bi-folder"></i></span>
            <div>
                <span class="fc-admin-stat__label">Danh mục</span>
                <strong class="fc-admin-stat__value">{{ number_format($stats['categories']) }}</strong>
            </div>
        </a>
        <a href="{{ route('admin.decks.index') }}" class="fc-admin-stat">
            <span class="fc-admin-stat__icon" aria-hidden="true"><i class="bi bi-collection"></i></span>
            <div>
                <span class="fc-admin-stat__label">Bộ thẻ</span>
                <strong class="fc-admin-stat__value">{{ number_format($stats['decks']) }}</strong>
            </div>
        </a>
        <a href="{{ route('admin.cards.index') }}" class="fc-admin-stat">
            <span class="fc-admin-stat__icon" aria-hidden="true"><i class="bi bi-card-text"></i></span>
            <div>
                <span class="fc-admin-stat__label">Thẻ học</span>
                <strong class="fc-admin-stat__value">{{ number_format($stats['cards']) }}</strong>
            </div>
        </a>
    </section>

    <section class="fc-admin-card" aria-labelledby="admin-manage-title">
        <h2 id="admin-manage-title" class="fc-admin-card__title">Quản lý nội dung</h2>
        <div class="fc-admin-shortcuts">
            <a href="{{ route('admin.categories.index') }}" class="fc-admin-shortcut">
                <span class="fc-admin-stat__icon" aria-hidden="true"><i class="bi bi-folder"></i></span>
                <div>
                    <strong>Danh mục</strong>
                    <span>Thêm, sửa, xóa danh mục kiến thức</span>
                </div>
            </a>
            <a href="{{ route('admin.decks.index') }}" class="fc-admin-shortcut">
                <span class="fc-admin-stat__icon" aria-hidden="true"><i class="bi bi-collection"></i></span>
                <div>
                    <strong>Bộ thẻ</strong>
                    <span>Quản lý bộ thẻ và trạng thái xuất bản</span>
                </div>
            </a>
            <a href="{{ route('admin.cards.index') }}" class="fc-admin-shortcut">
                <span class="fc-admin-stat__icon" aria-hidden="true"><i class="bi bi-card-text"></i></span>
                <div>
                    <strong>Thẻ học</strong>
                    <span>Soạn câu hỏi, đáp án và hình ảnh</span>
                </div>
            </a>
        </div>
    </section>

    <section class="fc-admin-card" aria-labelledby="admin-recent-title">
        <h2 id="admin-recent-title" class="fc-admin-card__title">Bộ thẻ gần đây</h2>
        <div class="table-responsive">
            <table class="fc-admin-table">
                <thead>
                    <tr>
                        <th>Tên bộ thẻ</th>
                        <th>Danh mục</th>
                        <th>Số thẻ</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentDecks as $deck)
                        <tr>
                            <td class="fw-semibold">{{ $deck->title }}</td>
                            <td class="text-muted">{{ $deck->category?->name ?? '—' }}</td>
                            <td>{{ $deck->cards_count }} thẻ</td>
                            <td>
                                <span class="fc-admin-badge {{ $deck->status === 'published' ? 'fc-admin-badge--published' : 'fc-admin-badge--draft' }}">
                                    {{ $deck->status === 'published' ? 'Đã xuất bản' : 'Bản nháp' }}
                                </span>
                            </td>
                            <td>
                                <div class="fc-admin-actions">
                                    <a href="{{ route('admin.cards.index', ['deck' => $deck->id]) }}" class="btn btn-sm btn-outline-secondary">Thẻ học</a>
                                    <a href="{{ route('admin.decks.edit', $deck) }}" class="btn btn-sm btn-outline-primary">Sửa</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">Chưa có bộ thẻ nào.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
