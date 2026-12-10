<?php

namespace App\Services;

use App\Models\StudyProgress;
use App\Models\CardReviewSchedule;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use DomainException;

class StudyProgressService
{
    private const TIMEZONE = 'Asia/Ho_Chi_Minh';
    public function __construct(
        private ReviewScheduleService $scheduler,
        private CardClassificationService $classifier
    ) {}

    public function prepareEvaluation(
        int $userId,
        int $cardId,
        ? StudyProgress $progress,
        ? CardReviewSchedule $schedule,
        CarbonImmutable $now,
        string $status,
        string $difficulty,
        bool $reviewedToday
    ): array {
        if($userId < 1 || $cardId < 1) {
            throw new InvalidArgumentException(
                'Invalid user or card ID.'
            );
        }

        foreach([$progress, $schedule] as $record) {
            if($record !== null && (
                (int) $record->user_id !== $userId
                || (int) $record->card_id !== $cardId
            )) {
                throw new InvalidArgumentException(
                    'Record does not belong to this user and card.'
                );
            }
        }

        $type = $this->classifier->classify(
            $progress,
            $schedule,
            $now,
            $reviewedToday
        );

        if(!in_array($type, [
            CardClassificationService::NEW,
            CardClassificationService::DUE,
            CardClassificationService::OVERDUE,
        ], true)) {
            throw new DomainException(
                'Card is not eligible for a scheduled evaluation.'
            );
        }

        $nextReviewDate = $this->scheduler
            ->calculateNextReviewDate($status, $difficulty, $now);

        $today = $now 
            ->setTimezone(self::TIMEZONE)
            ->toDateString();

        $reviewedAt = $now 
            ->setTimezone('UTC')
            ->format('Y-m-d H:i:s');

        $preparedProgress = $progress === null
            ? new StudyProgress()
            : clone $progress;

        $preparedProgress->user_id = $userId;
        $preparedProgress->card_id = $cardId;
        $preparedProgress->status = $status;
        $preparedProgress->review_count = ($progress?->review_count ?? 0) + 1;  // ?->: tránh truy cập thuộc tính khi đối tượng bằng null
        $preparedProgress->last_reviewed_at = $reviewedAt;

        $preparedSchedule = $schedule === null 
            ? new CardReviewSchedule()
            : clone $schedule;

        $preparedSchedule->user_id = $userId;
        $preparedSchedule->card_id = $cardId;
        $preparedSchedule->last_review_date = $today;
        $preparedSchedule->next_review_date = $nextReviewDate;


        return [
            'type' => $type,
            'progress' => $preparedProgress,
            'schedule' => $preparedSchedule,
        ];
    }
}
