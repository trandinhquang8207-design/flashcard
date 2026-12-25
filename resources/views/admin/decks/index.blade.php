@extends('layouts.admin')

@section('title', 'Quản lý Bộ thẻ - Admin')
@section('breadcrumb', 'Quản trị / Bộ thẻ')

@section('content')
    <div class="fc-admin-head">
        <div>
            <h1>Quản lý Bộ thẻ</h1>
            <p>Tạo mới, chỉnh sửa và xuất bản kho thẻ học IT.</p>
        </div>
        <a href="{{ route('admin.decks.create') }}" class="btn btn-primary btn-sm px-3 py-2">
            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Thêm bộ thẻ mới
        </a>
    </div>

    <div class="fc-admin-card">
        <form method="GET" action="{{ route('admin.decks.index') }}" class="fc-admin-filter">
            <input type="search" name="q" value="{{ $keyword }}" class="form-control form-control-sm" placeholder="Tìm theo tên bộ thẻ...">

            <select name="category" class="form-select form-select-sm" aria-label="Lọc theo danh mục">
                <option value="">Tất cả danh mục</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}" @selected((string) $categoryId === (string) $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>

            <select name="status" class="form-select form-select-sm" aria-label="Lọc theo trạng thái">
                <option value="">Tất cả trạng thái</option>
                <option value="published" @selected($status === 'published')>Đã xuất bản</option>
                <option value="draft" @selected($status === 'draft')>Bản nháp</option>
            </select>

            <button type="submit" class="btn btn-primary btn-sm px-3">Lọc</button>
            @if ($keyword !== '' || $categoryId || $status)
                <a href="{{ route('admin.decks.index') }}" class="btn btn-outline-secondary btn-sm">Xóa lọc</a>
            @endif
        </form>
    </div>

    <div class="fc-admin-card">
        <div class="table-responsive">
            <table class="fc-admin-table">
                <thead>
                    <tr>
                        <th>Bộ thẻ</th>
                        <th>Danh mục</th>
                        <th>Số thẻ</th>
                        <th>Hiển thị</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($decks as $deck)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    @if ($deck->cover_image)
                                        <img src="{{ asset('storage/' . $deck->cover_image) }}" alt="" class="fc-admin-thumb">
                                    @endif
                                    <div>
                                        <div class="fw-semibold">{{ $deck->title }}</div>
                                        <small class="text-muted">{{ $deck->slug }}</small>
                                    </div>
                                </div>
                            </td>
                            <td><span class="fc-admin-badge fc-admin-badge--neutral">{{ $deck->category?->name ?? '—' }}</span></td>
                            <td>{{ $deck->cards_count }} thẻ</td>
                            <td>
                                <span class="fc-admin-badge fc-admin-badge--neutral">
                                    {{ $deck->visibility === 'public' ? 'Công khai' : 'Riêng tư' }}
                                </span>
                            </td>
                            <td>
                                <span class="fc-admin-badge {{ $deck->status === 'published' ? 'fc-admin-badge--published' : 'fc-admin-badge--draft' }}">
                                    {{ $deck->status === 'published' ? 'Đã xuất bản' : 'Bản nháp' }}
                                </span>
                            </td>
                            <td>
                                <div class="fc-admin-actions">
                                    <a href="{{ route('admin.cards.index', ['deck' => $deck->id]) }}" class="btn btn-sm btn-outline-secondary">Thẻ học</a>
                                    <a href="{{ route('admin.decks.edit', $deck) }}" class="btn btn-sm btn-outline-primary">Sửa</a>
                                    <form method="POST" action="{{ route('admin.decks.destroy', $deck) }}" onsubmit="return confirm('Xóa mềm bộ thẻ này?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Xóa</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">Không tìm thấy bộ thẻ nào.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($decks->hasPages())
            <div class="mt-3">{{ $decks->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>
@endsection
