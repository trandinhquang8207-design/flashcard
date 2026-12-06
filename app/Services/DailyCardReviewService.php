<?php

namespace App\Services;

use App\Models\DailyCardReview;
use App\Models\DailyStudyGoal;
use Carbon\CarbonImmutable;
use DomainException;
use InvalidArgumentException;

class DailyCardReviewService
{
    private const TIMEZONE = 'Asia/Ho_Chi_Minh';
    public function resolveTaskType(string $type): ?string {
        return match($type) {
            CardClassificationService::NEW => 'new',
            CardClassificationService::DUE,
            CardClassificationService::OVERDUE => 'due_review',

            default => null,
        };
    }

    public function prepareReview(
        DailyStudyGoal $goal,
        int $userId,
        int $cardId,
        string $type,
        CarbonImmutable $now
    ): DailyCardReview {
        if($userId < 1 || $cardId < 1) {
            throw new InvalidArgumentException(
                'Invalid user or card ID.'
            );
        }

        if(!$goal->exists || $goal->getKey() === null) {
            throw new InvalidArgumentException(
                'A persisted daily goal is required.'
            );
        }

        $today = $now 
            ->setTimezone(self::TIMEZONE)
            ->toDateString();

        if(
            (int) $goal->user_id !== $userId
            || $goal->study_date?->toDateString() !== $today
        ) {
            throw new InvalidArgumentException(
                'Daily goal does not match the user and study date.'
            );
        }

        $taskType = $this->resolveTaskType($type);

        if($taskType === null) {
            throw new DomainException(
                'Card is not eligible for a daily task.'
            );
        }

        if(
            $goal->dailyCardReviews()
                ->where('card_id', $cardId)
                ->exists()
        ) {
            throw new DomainException(
                'Card has already been recorded for this daily goal.'
            );
        }

        $review = new DailyCardReview();

        $review->daily_study_goal_id = $goal->getKey();

        $review->card_id = $cardId;

        $review->task_type = $taskType;

        $review->first_reviewed_at = $now 
            ->setTimezone('UTC')
            ->format('Y-m-d H:i:s');

        return $review;
    }
}
