@extends('layouts.admin')

@section('title', 'Quản lý Danh mục - Admin')
@section('breadcrumb', 'Quản trị / Danh mục')

@section('content')
    <div class="fc-admin-head">
        <div>
            <h1>Quản lý Danh mục</h1>
            <p>Tổ chức các chủ đề kiến thức IT cho kho Flashcard.</p>
        </div>
        <a href="{{ route('admin.categories.create') }}" class="btn btn-primary btn-sm px-3 py-2">
            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Thêm danh mục
        </a>
    </div>

    <div class="fc-admin-card">
        <form method="GET" action="{{ route('admin.categories.index') }}" class="fc-admin-filter">
            <input type="search" name="q" value="{{ $keyword }}" class="form-control form-control-sm" placeholder="Tìm theo tên hoặc slug...">
            <button type="submit" class="btn btn-primary btn-sm px-3">Tìm kiếm</button>
            @if ($keyword !== '')
                <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-secondary btn-sm">Xóa lọc</a>
            @endif
        </form>
    </div>

    <div class="fc-admin-card">
        <div class="table-responsive">
            <table class="fc-admin-table">
                <thead>
                    <tr>
                        <th>Tên danh mục</th>
                        <th>Slug</th>
                        <th>Số bộ thẻ</th>
                        <th>Mô tả</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td class="fw-semibold">{{ $category->name }}</td>
                            <td><code>{{ $category->slug }}</code></td>
                            <td>{{ $category->decks_count }} bộ thẻ</td>
                            <td class="text-muted">{{ \Illuminate\Support\Str::limit($category->description, 60) ?: '—' }}</td>
                            <td>
                                <div class="fc-admin-actions">
                                    <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-sm btn-outline-primary">Sửa</a>
                                    <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Xóa danh mục này?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Xóa</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">Không tìm thấy danh mục nào.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($categories->hasPages())
            <div class="mt-3">{{ $categories->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>
@endsection
