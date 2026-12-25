<?php

namespace App\Http\Controllers;

use App\Http\Requests\StudyEvaluationRequest;

use App\Models\Card;
use App\Models\Deck;
use App\Services\CardClassificationService;
use App\Services\StudyCardPoolService;
use App\Services\StudyEvaluationService;

use Carbon\CarbonImmutable;

use DomainException;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\Response;
use Illuminate\Http\RedirectResponse;


class StudyController extends Controller
{
    public function __construct(
        private StudyCardPoolService $pool,
        private StudyEvaluationService $evaluation
    ) {}

    // Tiếp tục học những thẻ chưa từng học.
    // Ưu tiên bộ thẻ vừa học gần nhất.
    public function fresh(
        Request $request
    ): RedirectResponse {

        // 1. Lấy người dùng đang đăng nhập.
        $user = $request->user();


        // 2. Điều kiện lọc dữ liệu cá nhân.
        $mine = fn ($q) => $q->where(
            'user_id',
            $user->id
        );


        // 3. Tìm bộ thẻ được học gần nhất.
        $recent = $user->studyProgress()

            ->join(
                'cards',
                'cards.id',
                '=',
                'study_progress.card_id'
            )

            ->orderByDesc('last_reviewed_at')

            ->orderByDesc('study_progress.id')

            ->value('cards.deck_id');


        // 4. Tìm bộ thẻ còn thẻ mới.
        $deckId = $this->pool->cardsFor(
            $user,
            CarbonImmutable::now('UTC')
        )

            // Chưa có tiến độ học tập.
            ->whereDoesntHave(
                'studyProgress',
                $mine
            )

            // Chưa có lịch ôn tập.
            ->whereDoesntHave(
                'cardReviewSchedules',
                $mine
            )

            // Chưa đánh giá hôm nay.
            ->having('reviewed_today', 0)

            // Ưu tiên bộ vừa học gần nhất.
            ->when(
                $recent,
                fn ($q) => $q->orderByRaw(
                    'deck_id = ? DESC',
                    [$recent]
                )
            )

            // Sắp xếp thứ tự bộ thẻ và thẻ.
            ->orderBy('deck_id')

            ->orderBy('position')

            ->orderBy('id')

            // Lấy bộ thẻ đầu tiên phù hợp.
            ->first()
            ?->deck_id;


        // 5. Nếu tìm thấy bộ thẻ còn thẻ mới.
        if ($deckId !== null) {

            return redirect()->route(
                'study.show',
                [
                    'deck' => $deckId,
                    'mode' => 'new',
                ]
            );

        }


        // 6. Nếu đã học hết toàn bộ thẻ mới.
        return redirect()

            ->route('decks.index')

            ->with(
                'study_note',
                'Bạn đã học hết các thẻ mới hiện có.'
            );

    }

    // Hiển thị phiên học Flashcard.
    public function show(
        Request $request,
        Deck $deck
    ): Response {

        // 1. Kiểm tra quyền học bộ thẻ.
        Gate::authorize('study', $deck);

        // 2. Xác định thời gian hiện tại.
        $now = CarbonImmutable::now('UTC');


        // 3. Kiểm tra chế độ chỉ học thẻ mới.
        $newOnly = $request->query('mode') === 'new';


        // 4. Lấy dữ liệu thẻ của người dùng.
        $cards = $this->pool->cardsFor(
            $request->user(),
            $now
        )

            // Chỉ lấy thẻ thuộc bộ hiện tại.
            ->where('deck_id', $deck->id)

            // Bổ sung nội dung câu hỏi và đáp án.
            ->addSelect([

                'front_text',

                'back_text',

                'front_image',

                'back_image',

            ])

            // Sắp xếp theo thứ tự học.
            ->orderBy('position')

            ->orderBy('id')

            ->get()


            // Chuẩn hóa dữ liệu từng Flashcard.
            ->map(
                fn ($card) =>
                    $this->pool->studyCard($card, $now)
            )


            // Nếu đang học nhiệm vụ thẻ mới,
            // chỉ lấy những thẻ chưa từng học.
            ->filter(
                fn ($card) =>
                    !$newOnly || $card['type'] === 'new'
            )


            // Đánh lại chỉ số mảng.
            ->values()

            // Chuyển Collection thành array.
            ->all();


        // 5. Truyền dữ liệu sang giao diện học.
        return response()->view('study.show', [

            'title' => $newOnly
                ? 'Học thẻ mới'
                : 'Học Flashcard',

            'deckName' => $deck->title,

            'cards' => $cards,

            'expectedStudyDate' => $now
                ->setTimezone('Asia/Ho_Chi_Minh')
                ->toDateString(),


            // Xác định đường dẫn khi thoát phiên học.
            'exitUrl' => $newOnly

                ? route('home')

                : route('decks.show', [

                    'deck' => $deck

                ] + $request->only([

                    'q',

                    'category',

                    'page',

                ])),


            'newOnly' => $newOnly,

        ])->header(
            'Cache-Control',
            'private, no-store'
        );

    }

    public function evaluate(
        StudyEvaluationRequest $request,
        Card $card
    ): JsonResponse {
        $data = $request->validated();

        try {
            $result = $this->evaluation->evaluate(
                $request->user(),
                (int) $card->getKey(),
                $data['status'],
                $data['difficulty'],
                $data['expected_study_date']
            );
        }
        catch (DomainException $exception) {

            return response()->json([

                // Xác định nguyên nhân lỗi.
                'reason' =>

                    $data['expected_study_date']
                        !== now('Asia/Ho_Chi_Minh')
                            ->toDateString()

                    ? 'date_changed'

                    : 'ineligible',


                // Thông báo cho người dùng.
                'message' =>
                    'Thẻ hoặc phiên học không còn hợp lệ. Vui lòng tải lại trang.',

            ], 409);

        }

        return response()->json([
            'message' => 'Đã ghi nhận kết quả học tập.',
            'data' => $result,
        ]);
    }
}
