@extends('layouts.admin')

@php $isEdit = $card->exists; @endphp
@section('title', ($isEdit ? 'Sửa thẻ học' : 'Thêm thẻ học') . ' - Admin')
@section('breadcrumb', 'Quản trị / Thẻ học / ' . ($isEdit ? 'Sửa' : 'Thêm mới'))

@section('content')
    <div class="fc-admin-head">
        <div>
            <h1>{{ $isEdit ? 'Sửa thẻ học' : 'Thêm thẻ học mới' }}</h1>
            <p>Nhập nội dung mặt trước (câu hỏi) và mặt sau (đáp án), có thể đính kèm hình ảnh.</p>
        </div>
        <a href="{{ route('admin.cards.index', array_filter(['deck' => $selectedDeckId])) }}" class="btn btn-outline-secondary btn-sm">Quay lại</a>
    </div>

    <div class="fc-admin-card">
        <form method="POST" enctype="multipart/form-data"
              action="{{ $isEdit ? route('admin.cards.update', $card) : route('admin.cards.store') }}">
            @csrf
            @if ($isEdit) @method('PUT') @endif

            <div class="row g-3 mb-3">
                <div class="col-md-9">
                    <label for="deck_id" class="form-label fw-semibold">Thuộc bộ thẻ <span class="text-danger">*</span></label>
                    <select id="deck_id" name="deck_id" required class="form-select @error('deck_id') is-invalid @enderror">
                        <option value="">-- Chọn bộ thẻ --</option>
                        @foreach ($decks as $d)
                            <option value="{{ $d->id }}" @selected((string) old('deck_id', $selectedDeckId) === (string) $d->id)>
                                {{ $d->title }}
                            </option>
                        @endforeach
                    </select>
                    @error('deck_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-3">
                    <label for="position" class="form-label fw-semibold">Thứ tự <span class="text-danger">*</span></label>
                    <input id="position" name="position" type="number" min="1" max="10000" required
                           value="{{ old('position', $card->position ?? 1) }}"
                           class="form-control @error('position') is-invalid @enderror">
                    @error('position') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="front_text" class="form-label fw-semibold">Mặt trước (Câu hỏi) <span class="text-danger">*</span></label>
                    <textarea id="front_text" name="front_text" rows="4" required maxlength="2000"
                              class="form-control @error('front_text') is-invalid @enderror">{{ old('front_text', $card->front_text) }}</textarea>
                    @error('front_text') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-6">
                    <label for="back_text" class="form-label fw-semibold">Mặt sau (Đáp án) <span class="text-danger">*</span></label>
                    <textarea id="back_text" name="back_text" rows="4" required maxlength="2000"
                              class="form-control @error('back_text') is-invalid @enderror">{{ old('back_text', $card->back_text) }}</textarea>
                    @error('back_text') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label for="front_image" class="form-label fw-semibold">Ảnh mặt trước (tùy chọn)</label>
                    <input id="front_image" name="front_image" type="file" accept="image/jpeg,image/png,image/webp"
                           class="form-control @error('front_image') is-invalid @enderror">
                    @error('front_image') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    @if ($card->front_image)
                        <div class="mt-2 d-flex align-items-center gap-3">
                            <img src="{{ \App\Models\Card::imageUrl($card->front_image) }}"
                                alt="Ảnh mặt trước"
                                class="fc-admin-preview">
                            <div class="form-check">
                                <input id="remove_front_image" name="remove_front_image" value="1" type="checkbox" class="form-check-input">
                                <label for="remove_front_image" class="form-check-label text-danger">Xóa ảnh</label>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="col-md-6">
                    <label for="back_image" class="form-label fw-semibold">Ảnh mặt sau (tùy chọn)</label>
                    <input id="back_image" name="back_image" type="file" accept="image/jpeg,image/png,image/webp"
                           class="form-control @error('back_image') is-invalid @enderror">
                    @error('back_image') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    @if ($card->back_image)
                        <div class="mt-2 d-flex align-items-center gap-3">
                            <img src="{{ \App\Models\Card::imageUrl($card->back_image) }}"
                                alt="Ảnh mặt sau"
                                class="fc-admin-preview">
                            <div class="form-check">
                                <input id="remove_back_image" name="remove_back_image" value="1" type="checkbox" class="form-check-input">
                                <label for="remove_back_image" class="form-check-label text-danger">Xóa ảnh</label>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Lưu thay đổi' : 'Tạo thẻ học' }}</button>
                <a href="{{ route('admin.cards.index', array_filter(['deck' => $selectedDeckId])) }}" class="btn btn-outline-secondary">Hủy</a>
            </div>
        </form>
    </div>
@endsection
