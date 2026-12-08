<?php

namespace App\Http\Controllers;

use App\Http\Requests\StudyEvaluationRequest;

use App\Models\Card;
use App\Models\Deck;

use App\Services\CardClassificationService;
use App\Services\StudyEvaluationService;

use Carbon\CarbonImmutable;

use DomainException;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;


class StudyController extends Controller
{
    public function __construct(
        private CardClassificationService $classifier,
        private StudyEvaluationService $evaluation
    ) {}

    //lấy dữ liệu để hiển thị trang học cho một bộ thẻ.
    public function show(Request $request, Deck $deck): View {
        $user = $request->user();

        Gate::authorize('study', $deck);

        //xác định thời gian học
        $userId = (int) $user->getKey();

        $now = CarbonImmutable::now('UTC');

        $today = $now
            ->setTimezone('Asia/Ho_Chi_Minh')
            ->toDateString();

        //Truy vấn các thẻ thuộc bộ thẻ
        $cards = $deck->cards()
            ->with([
                'studyProgress' => fn($query) =>
                    $query->where('user_id', $userId),

                'cardReviewSchedules' => fn($query) =>
                    $query->where('user_id', $userId),
            ])
            ->withExists([
                'dailyCardReviews as reviewed_today' =>
                    function($query) use ($userId, $today) {
                        $query->whereHas(
                            'dailyStudyGoal',
                            function($goal) use ($userId, $today) {
                                $goal->where('user_id', $userId)
                                    ->where('study_date', $today);
                            }
                        );
                    },
            ])
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        $studyCards = [];
        
        foreach($cards as $card) {
            $type = $this->classifier->classify(
                $card->studyProgress->first(),
                $card->cardReviewSchedules->first(),
                $now,
                (bool) $card->reviewed_today
            );

            $studyCards[] = [
                'id' => (int) $card->getKey(),
                'front_text' => $card->front_text,
                'back_text' => $card->back_text,
                'front_image' => $card->front_image,
                'back_image' => $card->back_image,
                'type' => $type,

                'can_evaluate' => in_array($type, [
                    CardClassificationService::NEW,
                    CardClassificationService::DUE,
                    CardClassificationService::OVERDUE,
                ], true),
            ];
        }

        return view('study.show', [
            'deck' => $deck,
            'cards' => $studyCards,
            'expectedStudyDate' => $today,
        ]);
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
        catch(DomainException $exception) {
            return response()->json([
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
