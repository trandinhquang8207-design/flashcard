<?php

namespace App\Services;

use App\Models\User;
use App\Models\Card;
use App\Models\Deck;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use DomainException;
use InvalidArgumentException;
use RuntimeException;

class StudyEvaluationService
{
    private const TIMEZONE = 'Asia/Ho_Chi_Minh';
    public function __construct(
        private StudyProgressService $progressService,

        private DailyStudyService $dailyService,

        private DailyCardReviewService $reviewService,

        private StreakService $streak
    ) {}

    public function evaluate(
        User $actor,
        int $cardId,
        string $status,
        string $difficulty,
        string $expectedStudyDate
    ): array {
        if(
            !$actor->exists
            || $actor->getKey() === null
            || $cardId < 1
        ) {
            throw new InvalidArgumentException(
                'Invalid user or card.'
            );
        }

        return DB::transaction(function() use (
            $actor,
            $cardId,
            $status,
            $difficulty,
            $expectedStudyDate
        ) {
            $user = User::query()
                ->lockForUpdate()
                ->findOrFail($actor->getKey());

            $card = Card::query()
                ->lockForUpdate()
                ->findOrFail($cardId);

            $deck = Deck::query()
                ->lockForUpdate()
                ->findOrFail($card->deck_id);

            Gate::forUser($user)->authorize('study', $deck);

            $now = CarbonImmutable::now('UTC');

            $today = $now
                ->setTimezone(self::TIMEZONE)
                ->toDateString();

            if($expectedStudyDate !== $today) {
                throw new DomainException(
                    'Study date has changed. Refresh the page.'
                );
            }

            $userId = (int) $user->getKey();

            $progress = $card->studyProgress()
                ->where('user_id', $userId)
                ->first();

            $schedule = $card->cardReviewSchedules()
                ->where('user_id', $userId)
                ->first();

            $reviewedToday = $card->dailyCardReviews()
                ->whereHas(
                    'dailyStudyGoal', 
                    function($query) use ($userId, $today) {
                        $query->where('user_id', $userId)
                            ->where('study_date', $today);
                    }
                )
                ->exists();

            
            $prepared = $this->progressService
                ->prepareEvaluation(
                    $userId,
                    $cardId,
                    $progress,
                    $schedule,
                    $now,
                    $status,
                    $difficulty,
                    $reviewedToday
                );

                $goal = $this->dailyService->prepareGoal(
                    $user,
                    $now,
                    $prepared['type']
                );

                if($goal === null) {
                    throw new DomainException(
                        'No eligible daily goal. Refresh the page.'
                    );
                }
                
                if(!$goal->exists){
                    $this->persist($goal);
                }

                $review = $this->reviewService->prepareReview(
                    $goal,
                    $userId,
                    $cardId,
                    $prepared['type'],
                    $now
                );

                $this->persist($prepared['progress']);

                $this->persist($prepared['schedule']);

                $this->persist($review);

                // Kiểm tra người dùng vừa hoàn thành
                // toàn bộ mục tiêu ngày hay chưa.
                $completedNow = $this->dailyService
                    ->prepareCompletion(
                        $goal,
                        $now
                    );


                // Lưu thời điểm hoàn thành nhiệm vụ.
                if ($completedNow) {

                    $this->persist($goal);

                }
                
                return [

                    // Loại thẻ vừa đánh giá.
                    'type' => $prepared['type'],


                    // Trạng thái ghi nhớ.
                    'status' =>
                        $prepared['progress']->status,


                    // Tổng số lần đánh giá.
                    'review_count' =>
                        $prepared['progress']->review_count,


                    // Ngày ôn tiếp theo.
                    'next_review_date' =>

                        $prepared['schedule']

                            ->next_review_date

                            ->toDateString(),


                    // Chỉ tính lại Streak khi vừa
                    // hoàn thành mục tiêu ngày.
                    'current_streak' => $completedNow

                        ? $this->streak->getForUser(
                            $user,
                            $now
                        )['current_streak']

                        : null,


                    // Trạng thái nhiệm vụ hôm nay.
                    'daily' => $this->dailyService->getToday(
                        $user,
                        $now
                    ),

                ];
        });

    }

    private function persist(Model $model): void {
        if(!$model->save()) {
            throw new RuntimeException(
                'Unable to save study data.'
            );
        }
    }
}
