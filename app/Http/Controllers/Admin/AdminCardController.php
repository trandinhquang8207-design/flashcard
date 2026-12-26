<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Card;
use App\Models\Deck;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AdminCardController extends Controller
{
    /**
     * 1. Hiển thị danh sách Flashcard.
     * Giữ nguyên chức năng tìm kiếm và phân trang.
     */
    public function index(Request $request): View
    {
        $keyword = trim(
            (string) $request->query('q', '')
        );

        $deckId = $request->query('deck');

        $cards = Card::query()

            ->with('deck:id,title')

            ->whereHas('deck')

            ->when(
                is_numeric($deckId),
                fn ($q) => $q->where(
                    'deck_id',
                    (int) $deckId
                )
            )

            ->when(
                $keyword !== '',
                fn ($q) => $q->where(
                    fn ($sub) => $sub
                        ->where(
                            'front_text',
                            'like',
                            "%{$keyword}%"
                        )
                        ->orWhere(
                            'back_text',
                            'like',
                            "%{$keyword}%"
                        )
                )
            )

            ->orderBy('deck_id')
            ->orderBy('position')
            ->orderBy('id')

            ->paginate(15)

            ->withQueryString();

        return view('admin.cards.index', [

            'cards' => $cards,

            'decks' => Deck::orderBy('title')
                ->get(['id', 'title']),

            'keyword' => $keyword,

            'deckId' => $deckId,

        ]);
    }


    /**
     * 2. Hiển thị form thêm Flashcard.
     */
    public function create(Request $request): View
    {
        $deckId = $request->query('deck');

        $nextPos = is_numeric($deckId)

            ? (
                (int) Card::where(
                    'deck_id',
                    (int) $deckId
                )->max('position') + 1
            )

            : 1;

        return view('admin.cards.form', [

            'card' => new Card([
                'position' => $nextPos
            ]),

            'selectedDeckId' => is_numeric($deckId)
                ? (int) $deckId
                : null,

            'decks' => Deck::orderBy('title')
                ->get(['id', 'title']),

        ]);
    }


    /**
     * 3. Thêm Flashcard mới.
     * Lưu hình ảnh trực tiếp vào database.
     */
    public function store(Request $request): RedirectResponse
    {
        // Kiểm tra dữ liệu đầu vào.
        $data = $this->validateCard($request);

        // Kiểm tra bộ thẻ.
        $deck = Deck::findOrFail($data['deck_id']);

        // Lưu thẻ và hình ảnh.
        $this->saveCard(
            $request,
            new Card(),
            $deck,
            $data
        );

        return redirect()
            ->route('admin.cards.index', [
                'deck' => $deck->id
            ])
            ->with(
                'status',
                'Đã thêm thẻ học mới.'
            );
    }


    /**
     * 4. Hiển thị form chỉnh sửa Flashcard.
     */
    public function edit(Card $card): View
    {
        return view('admin.cards.form', [

            'card' => $card,

            'selectedDeckId' => $card->deck_id,

            'decks' => Deck::orderBy('title')
                ->get(['id', 'title']),

        ]);
    }


    /**
     * 5. Cập nhật Flashcard.
     */
    public function update(
        Request $request,
        Card $card
    ): RedirectResponse {

        // Kiểm tra dữ liệu đầu vào.
        $data = $this->validateCard($request);

        // Kiểm tra bộ thẻ.
        $deck = Deck::findOrFail($data['deck_id']);

        // Cập nhật thẻ và hình ảnh.
        $this->saveCard(
            $request,
            $card,
            $deck,
            $data
        );

        return redirect()
            ->route('admin.cards.index', [
                'deck' => $deck->id
            ])
            ->with(
                'status',
                'Đã cập nhật thẻ học.'
            );
    }


    /**
     * 6. Xóa Flashcard.
     */
    public function destroy(Card $card): RedirectResponse
    {
        // Giữ nguyên điều kiện bảo vệ lịch sử học.
        if (
            $card->studyProgress()->exists() ||
            $card->cardReviewSchedules()->exists()
        ) {
            return back()->with(
                'error',
                'Không thể xóa thẻ đã có lịch sử học tập của người dùng.'
            );
        }

        $deckId = $card->deck_id;

        // Lưu tham chiếu ảnh cũ.
        $oldImages = [
            $card->front_image,
            $card->back_image
        ];

        // Ảnh trong database tự động xóa
        // bằng khóa ngoại ON DELETE CASCADE.
        $card->delete();

        // Dọn các file ảnh cũ trong Storage.
        foreach ($oldImages as $old) {

            $this->cleanupLegacy($old);

        }

        return redirect()
            ->route('admin.cards.index', [
                'deck' => $deckId
            ])
            ->with(
                'status',
                'Đã xóa thẻ học.'
            );
    }


    /**
     * 7. Lưu nội dung Flashcard và hình ảnh.
     *
     * Sử dụng chung cho thêm mới và cập nhật.
     */
    private function saveCard(
        Request $request,
        Card $card,
        Deck $deck,
        array $data
    ): void {

        // Không đưa file upload trực tiếp vào bảng cards.
        unset(
            $data['deck_id'],
            $data['front_image'],
            $data['back_image']
        );

        // Bảo đảm nội dung và ảnh được lưu đồng bộ.
        DB::transaction(function () use (
            $request,
            $card,
            $deck,
            $data
        ) {

            // 7.1. Khóa bản ghi khi cập nhật.
            if ($card->exists) {

                $card = Card::lockForUpdate()
                    ->findOrFail($card->id);

            }

            // 7.2. Liên kết Flashcard với bộ thẻ.
            $card->deck()->associate($deck);

            // 7.3. Lưu nội dung chữ và vị trí.
            $card->fill($data)->saveOrFail();

            // 7.4. Xử lý ảnh hai mặt.
            foreach (['front', 'back'] as $side) {

                $field = $side . '_image';

                // Lấy file được upload.
                $file = $request->file($field);

                // Nếu không upload ảnh mới
                // và không yêu cầu xóa ảnh
                // thì giữ nguyên ảnh hiện tại.
                if (
                    !$file &&
                    !$request->boolean('remove_' . $field)
                ) {
                    continue;
                }

                // Lưu tham chiếu ảnh cũ.
                $old = $card->{$field};

                // 7.5. Xóa bản ghi ảnh cũ
                // của đúng mặt đang chỉnh sửa.
                DB::table('card_images')

                    ->where('card_id', $card->id)

                    ->where('side', $side)

                    ->delete();

                // Xóa tham chiếu cũ.
                $card->{$field} = null;

                // 7.6. Nếu có ảnh upload mới.
                if ($file) {

                    // Đọc dữ liệu nhị phân.
                    $bytes = $file->get();

                    if (
                        !is_string($bytes) ||
                        $bytes === ''
                    ) {
                        throw new \RuntimeException(
                            'Không thể đọc dữ liệu hình ảnh.'
                        );
                    }

                    // Lưu nội dung ảnh vào MySQL.
                    $imageId = DB::table('card_images')
                        ->insertGetId([

                            'card_id' => $card->id,

                            'side' => $side,

                            'mime_type' => $file->getMimeType(),

                            'file_size' => strlen($bytes),

                            'image_data' => $bytes,

                        ]);

                    // Lưu mã tham chiếu ảnh.
                    $card->{$field} = 'db:' . $imageId;

                }

                // 7.7. Chỉ xóa file Storage cũ
                // khi giao dịch database thành công.
                DB::afterCommit(
                    fn () => $this->cleanupLegacy($old)
                );

            }

            // 7.8. Cập nhật liên kết ảnh trên bảng cards.
            if ($card->isDirty()) {

                $card->saveOrFail();

            }

        });
    }


    /**
     * 8. Dọn dẹp ảnh từng lưu trong Laravel Storage.
     *
     * Không xử lý tham chiếu dạng db:ID.
     */
    private function cleanupLegacy(?string $old): void
    {
        if (
            $old &&

            preg_match(
                '~^cards/[a-zA-Z0-9_-]+\.(png|jpe?g|webp|gif)$~iD',
                $old
            ) &&

            !Card::where('front_image', $old)
                ->orWhere('back_image', $old)
                ->exists()
        ) {

            Storage::disk('public')->delete($old);

        }
    }


    /**
     * 9. Kiểm tra dữ liệu đầu vào.
     * Giữ nguyên quy tắc validation hiện tại.
     */
    private function validateCard(Request $request): array
    {
        return $request->validate([

            'deck_id' => [
                'required',
                'integer',
                'exists:decks,id'
            ],

            'front_text' => [
                'required',
                'string',
                'max:2000'
            ],

            'back_text' => [
                'required',
                'string',
                'max:2000'
            ],

            'position' => [
                'required',
                'integer',
                'min:1',
                'max:10000'
            ],

            'front_image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048'
            ],

            'back_image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048'
            ],

        ]);
    }
}