@extends('layouts.admin')

@php $isEdit = $category->exists; @endphp
@section('title', ($isEdit ? 'Sửa danh mục' : 'Thêm danh mục') . ' - Admin')
@section('breadcrumb', 'Quản trị / Danh mục / ' . ($isEdit ? 'Sửa' : 'Thêm mới'))

@section('content')
    <div class="fc-admin-head">
        <div>
            <h1>{{ $isEdit ? 'Sửa danh mục' : 'Thêm danh mục mới' }}</h1>
            <p>Slug sẽ tự động tạo từ tên nếu bạn để trống.</p>
        </div>
        <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-secondary btn-sm">Quay lại</a>
    </div>

    <div class="fc-admin-card">
        <form method="POST" action="{{ $isEdit ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
            @csrf
            @if ($isEdit) @method('PUT') @endif

            <div class="mb-3">
                <label for="name" class="form-label fw-semibold">Tên danh mục <span class="text-danger">*</span></label>
                <input id="name" name="name" type="text" required maxlength="150"
                       value="{{ old('name', $category->name) }}"
                       class="form-control @error('name') is-invalid @enderror">
                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="mb-3">
                <label for="slug" class="form-label fw-semibold">Slug (tùy chọn)</label>
                <input id="slug" name="slug" type="text" maxlength="150"
                       value="{{ old('slug', $category->slug) }}"
                       placeholder="vi-du-lap-trinh"
                       class="form-control @error('slug') is-invalid @enderror">
                @error('slug') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="mb-4">
                <label for="description" class="form-label fw-semibold">Mô tả</label>
                <textarea id="description" name="description" rows="3" maxlength="1000"
                          class="form-control @error('description') is-invalid @enderror">{{ old('description', $category->description) }}</textarea>
                @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Lưu thay đổi' : 'Tạo danh mục' }}</button>
                <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-secondary">Hủy</a>
            </div>
        </form>
    </div>
@endsection
