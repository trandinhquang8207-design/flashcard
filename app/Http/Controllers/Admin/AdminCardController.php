<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Card;
use App\Models\Deck;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AdminCardController extends Controller
{
    public function index(Request $request): View
    {
        $keyword = trim((string) $request->query('q', ''));
        $deckId = $request->query('deck');

        $cards = Card::query()
            ->with('deck:id,title')
            ->whereHas('deck')
            ->when(is_numeric($deckId), fn ($q) => $q->where('deck_id', (int) $deckId))
            ->when($keyword !== '', fn ($q) => $q->where(fn ($sub) => $sub
                ->where('front_text', 'like', "%{$keyword}%")
                ->orWhere('back_text', 'like', "%{$keyword}%")))
            ->orderBy('deck_id')
            ->orderBy('position')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.cards.index', [
            'cards' => $cards,
            'decks' => Deck::orderBy('title')->get(['id', 'title']),
            'keyword' => $keyword,
            'deckId' => $deckId,
        ]);
    }

    public function create(Request $request): View
    {
        $deckId = $request->query('deck');
        $nextPos = is_numeric($deckId)
            ? ((int) Card::where('deck_id', (int) $deckId)->max('position') + 1)
            : 1;

        return view('admin.cards.form', [
            'card' => new Card(['position' => $nextPos]),
            'selectedDeckId' => is_numeric($deckId) ? (int) $deckId : null,
            'decks' => Deck::orderBy('title')->get(['id', 'title']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateCard($request);
        $deck = Deck::findOrFail($data['deck_id']);

        foreach (['front_image', 'back_image'] as $field) {
            if ($request->hasFile($field)) {
                $data[$field] = $request->file($field)->store('cards', 'public');
            }
        }

        unset($data['deck_id']);
        $deck->cards()->create($data);

        return redirect()->route('admin.cards.index', ['deck' => $deck->id])
            ->with('status', 'Đã thêm thẻ học mới.');
    }

    public function edit(Card $card): View
    {
        return view('admin.cards.form', [
            'card' => $card,
            'selectedDeckId' => $card->deck_id,
            'decks' => Deck::orderBy('title')->get(['id', 'title']),
        ]);
    }

    public function update(Request $request, Card $card): RedirectResponse
    {
        $data = $this->validateCard($request);
        $deck = Deck::findOrFail($data['deck_id']);

        foreach (['front_image', 'back_image'] as $field) {
            if ($request->boolean("remove_{$field}") && $card->{$field}) {
                Storage::disk('public')->delete($card->{$field});
                $data[$field] = null;
            }
            if ($request->hasFile($field)) {
                if ($card->{$field}) {
                    Storage::disk('public')->delete($card->{$field});
                }
                $data[$field] = $request->file($field)->store('cards', 'public');
            }
        }

        unset($data['deck_id']);
        $card->deck()->associate($deck);
        $card->fill($data);
        $card->save();

        return redirect()->route('admin.cards.index', ['deck' => $deck->id])
            ->with('status', 'Đã cập nhật thẻ học.');
    }

    public function destroy(Card $card): RedirectResponse
    {
        if ($card->studyProgress()->exists() || $card->cardReviewSchedules()->exists()) {
            return back()->with('error', 'Không thể xóa thẻ đã có lịch sử học tập của người dùng.');
        }

        $deckId = $card->deck_id;
        foreach (['front_image', 'back_image'] as $field) {
            if ($card->{$field}) {
                Storage::disk('public')->delete($card->{$field});
            }
        }
        $card->delete();

        return redirect()->route('admin.cards.index', ['deck' => $deckId])
            ->with('status', 'Đã xóa thẻ học.');
    }

    private function validateCard(Request $request): array
    {
        return $request->validate([
            'deck_id' => ['required', 'integer', 'exists:decks,id'],
            'front_text' => ['required', 'string', 'max:2000'],
            'back_text' => ['required', 'string', 'max:2000'],
            'position' => ['required', 'integer', 'min:1', 'max:10000'],
            'front_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'back_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
    }
}
