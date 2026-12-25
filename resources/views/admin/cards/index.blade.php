@extends('layouts.admin')

@section('title', 'Quản lý Thẻ học - Admin')
@section('breadcrumb', 'Quản trị / Thẻ học')

@section('content')
    <div class="fc-admin-head">
        <div>
            <h1>Quản lý Thẻ học</h1>
            <p>Soạn nội dung mặt trước (câu hỏi), mặt sau (đáp án) và hình ảnh minh họa.</p>
        </div>
        <a href="{{ route('admin.cards.create', array_filter(['deck' => $deckId])) }}" class="btn btn-primary btn-sm px-3 py-2">
            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Thêm thẻ học
        </a>
    </div>

    <div class="fc-admin-card">
        <form method="GET" action="{{ route('admin.cards.index') }}" class="fc-admin-filter">
            <input type="search" name="q" value="{{ $keyword }}" class="form-control form-control-sm" placeholder="Tìm theo nội dung câu hỏi hoặc đáp án...">

            <select name="deck" class="form-select form-select-sm" aria-label="Lọc theo bộ thẻ">
                <option value="">Tất cả bộ thẻ</option>
                @foreach ($decks as $d)
                    <option value="{{ $d->id }}" @selected((string) $deckId === (string) $d->id)>{{ $d->title }}</option>
                @endforeach
            </select>

            <button type="submit" class="btn btn-primary btn-sm px-3">Lọc</button>
            @if ($keyword !== '' || $deckId)
                <a href="{{ route('admin.cards.index') }}" class="btn btn-outline-secondary btn-sm">Xóa lọc</a>
            @endif
        </form>
    </div>

    <div class="fc-admin-card">
        <div class="table-responsive">
            <table class="fc-admin-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Bộ thẻ</th>
                        <th>Mặt trước (Câu hỏi)</th>
                        <th>Mặt sau (Đáp án)</th>
                        <th>Ảnh</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($cards as $card)
                        <tr>
                            <td class="text-muted">{{ $card->position }}</td>
                            <td><span class="fc-admin-badge fc-admin-badge--neutral">{{ $card->deck?->title ?? '—' }}</span></td>
                            <td class="fw-semibold">{{ \Illuminate\Support\Str::limit($card->front_text, 65) }}</td>
                            <td class="text-muted">{{ \Illuminate\Support\Str::limit($card->back_text, 65) }}</td>
                            <td>
                                @if ($card->front_image || $card->back_image)
                                    <span class="fc-admin-badge fc-admin-badge--published">Có ảnh</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                <div class="fc-admin-actions">
                                    <a href="{{ route('admin.cards.edit', $card) }}" class="btn btn-sm btn-outline-primary">Sửa</a>
                                    <form method="POST" action="{{ route('admin.cards.destroy', $card) }}" onsubmit="return confirm('Xóa thẻ học này?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Xóa</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">Không tìm thấy thẻ học nào.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($cards->hasPages())
            <div class="mt-3">{{ $cards->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>
@endsection
