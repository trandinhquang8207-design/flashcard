@extends('layouts.admin')

@php $isEdit = $deck->exists; @endphp
@section('title', ($isEdit ? 'Sửa bộ thẻ' : 'Thêm bộ thẻ') . ' - Admin')
@section('breadcrumb', 'Quản trị / Bộ thẻ / ' . ($isEdit ? 'Sửa' : 'Thêm mới'))

@section('content')
    <div class="fc-admin-head">
        <div>
            <h1>{{ $isEdit ? 'Sửa bộ thẻ' : 'Thêm bộ thẻ mới' }}</h1>
            <p>Chỉ bộ thẻ ở trạng thái Công khai + Đã xuất bản mới hiển thị cho người học.</p>
        </div>
        <a href="{{ route('admin.decks.index') }}" class="btn btn-outline-secondary btn-sm">Quay lại</a>
    </div>

    <div class="fc-admin-card">
        <form method="POST" enctype="multipart/form-data"
              action="{{ $isEdit ? route('admin.decks.update', $deck) : route('admin.decks.store') }}">
            @csrf
            @if ($isEdit) @method('PUT') @endif

            <div class="row g-3 mb-3">
                <div class="col-md-7">
                    <label for="title" class="form-label fw-semibold">Tên bộ thẻ <span class="text-danger">*</span></label>
                    <input id="title" name="title" type="text" required maxlength="200"
                           value="{{ old('title', $deck->title) }}"
                           class="form-control @error('title') is-invalid @enderror">
                    @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-5">
                    <label for="category_id" class="form-label fw-semibold">Danh mục <span class="text-danger">*</span></label>
                    <select id="category_id" name="category_id" required class="form-select @error('category_id') is-invalid @enderror">
                        <option value="">-- Chọn danh mục --</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" @selected((string) old('category_id', $deck->category_id) === (string) $cat->id)>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('category_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="slug" class="form-label fw-semibold">Slug (tùy chọn)</label>
                    <input id="slug" name="slug" type="text" maxlength="200"
                           value="{{ old('slug', $deck->slug) }}"
                           placeholder="Tự tạo từ tên nếu để trống"
                           class="form-control @error('slug') is-invalid @enderror">
                    @error('slug') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-3">
                    <label for="visibility" class="form-label fw-semibold">Hiển thị</label>
                    <select id="visibility" name="visibility" class="form-select @error('visibility') is-invalid @enderror">
                        <option value="public" @selected(old('visibility', $deck->visibility) === 'public')>Công khai</option>
                        <option value="private" @selected(old('visibility', $deck->visibility) === 'private')>Riêng tư</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <label for="status" class="form-label fw-semibold">Trạng thái</label>
                    <select id="status" name="status" class="form-select @error('status') is-invalid @enderror">
                        <option value="published" @selected(old('status', $deck->status) === 'published')>Đã xuất bản</option>
                        <option value="draft" @selected(old('status', $deck->status) === 'draft')>Bản nháp</option>
                    </select>
                </div>
            </div>

            <div class="mb-3">
                <label for="description" class="form-label fw-semibold">Mô tả</label>
                <textarea id="description" name="description" rows="3" maxlength="2000"
                          class="form-control @error('description') is-invalid @enderror">{{ old('description', $deck->description) }}</textarea>
                @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="mb-4">
                <label for="cover_image" class="form-label fw-semibold">Ảnh bìa (JPG/PNG/WEBP, tối đa 2MB)</label>
                <input id="cover_image" name="cover_image" type="file" accept="image/jpeg,image/png,image/webp"
                       class="form-control @error('cover_image') is-invalid @enderror">
                @error('cover_image') <div class="invalid-feedback">{{ $message }}</div> @enderror

                @if ($deck->cover_image)
                    <div class="mt-2 d-flex align-items-center gap-3">
                        <img src="{{ asset('storage/' . $deck->cover_image) }}" alt="Ảnh bìa hiện tại" class="fc-admin-preview">
                        <div class="form-check">
                            <input id="remove_cover_image" name="remove_cover_image" value="1" type="checkbox" class="form-check-input">
                            <label for="remove_cover_image" class="form-check-label text-danger">Xóa ảnh bìa hiện tại</label>
                        </div>
                    </div>
                @endif
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Lưu thay đổi' : 'Tạo bộ thẻ' }}</button>
                <a href="{{ route('admin.decks.index') }}" class="btn btn-outline-secondary">Hủy</a>
            </div>
        </form>
    </div>
@endsection
