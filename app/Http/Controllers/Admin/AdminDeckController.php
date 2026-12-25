<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Deck;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminDeckController extends Controller
{
    public function index(Request $request): View
    {
        $keyword = trim((string) $request->query('q', ''));
        $categoryId = $request->query('category');
        $status = $request->query('status');

        $decks = Deck::query()
            ->with('category:id,name')
            ->withCount('cards')
            ->when($keyword !== '', fn ($q) => $q->where(fn ($sub) => $sub
                ->where('title', 'like', "%{$keyword}%")
                ->orWhere('description', 'like', "%{$keyword}%")))
            ->when(is_numeric($categoryId), fn ($q) => $q->where('category_id', (int) $categoryId))
            ->when(in_array($status, ['published', 'draft'], true), fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.decks.index', [
            'decks' => $decks,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'keyword' => $keyword,
            'categoryId' => $categoryId,
            'status' => $status,
        ]);
    }

    public function create(): View
    {
        return view('admin.decks.form', [
            'deck' => new Deck(['visibility' => 'public', 'status' => 'draft']),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateDeck($request);

        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = $request->file('cover_image')->store('decks', 'public');
        }

        $deck = new Deck($data);
        $deck->user()->associate($request->user());
        $deck->save();

        return redirect()->route('admin.decks.index')
            ->with('status', 'Đã tạo bộ thẻ mới.');
    }

    public function edit(Deck $deck): View
    {
        return view('admin.decks.form', [
            'deck' => $deck,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, Deck $deck): RedirectResponse
    {
        $data = $this->validateDeck($request, $deck);

        if ($request->boolean('remove_cover_image') && $deck->cover_image) {
            Storage::disk('public')->delete($deck->cover_image);
            $data['cover_image'] = null;
        }

        if ($request->hasFile('cover_image')) {
            if ($deck->cover_image) {
                Storage::disk('public')->delete($deck->cover_image);
            }
            $data['cover_image'] = $request->file('cover_image')->store('decks', 'public');
        }

        $deck->update($data);

        return redirect()->route('admin.decks.index')
            ->with('status', 'Đã cập nhật bộ thẻ.');
    }

    public function destroy(Deck $deck): RedirectResponse
    {
        $deck->delete();

        return redirect()->route('admin.decks.index')
            ->with('status', 'Đã xóa mềm bộ thẻ.');
    }

    private function validateDeck(Request $request, ?Deck $deck = null): array
    {
        $slugInput = trim((string) $request->input('slug', ''));
        $request->merge([
            'slug' => Str::slug($slugInput !== '' ? $slugInput : (string) $request->input('title', '')),
        ]);

        return $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'title' => ['required', 'string', 'max:200'],
            'slug' => [
                'required',
                'string',
                'max:200',
                Rule::unique('decks', 'slug')->ignore($deck?->id),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'visibility' => ['required', Rule::in(['public', 'private'])],
            'status' => ['required', Rule::in(['published', 'draft'])],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
    }
}
