<?php

namespace App\Services;

use App\Models\StudyProgress;
use App\Models\CardReviewSchedule;
use Carbon\CarbonImmutable;

class CardClassificationService
{
    private const TIMEZONE = 'Asia/Ho_Chi_Minh';

    public const NEW = 'new';
    public const DUE = 'due';
    public const OVERDUE = 'overdue';
    public const NOT_DUE = 'not_due';
    public const REVIEWED_TODAY = 'reviewed_today';
    public const NEEDS_REVIEW = 'needs_review';

    // Khai báo tham số và xác định ngày hiện tại
    public function classify(
        ?StudyProgress $progress,
        ?CardReviewSchedule $schedule,
        CarbonImmutable $now,
        bool $reviewedToday
    ): string {
        $today = $now
            ->setTimezone(self::TIMEZONE)
            ->toDateString();
        
        if($reviewedToday) {
            return self::REVIEWED_TODAY;
        }

        if($progress === null) {
            return $schedule === null
                ? self::NEW
                : self::NEEDS_REVIEW;
        }
        
        // Kiểm tra tiến độ học tập
        if(
            !in_array($progress->status, ['known', 'unknown'], true)
            || $progress->review_count < 1
            || $progress->last_reviewed_at === null   
        ) {
            return self::NEEDS_REVIEW;
        }

        // Kiểm tra thời điểm học có nằm trong tương lai không?
        if($progress->last_reviewed_at->greaterThan($now)) {
            return self::NEEDS_REVIEW;
        }
        
        // Lấy ngày học gần nhất theo giờ Việt Nam
        $progressDate = $progress->last_reviewed_at
            ->copy()
            ->setTimezone(self::TIMEZONE)
            ->toDateString();

        // Xử lý dữ liệu học cũ chưa có lịch ôn
        if($schedule === null) {
            return $progressDate === $today
                ? self::REVIEWED_TODAY
                : self::DUE;
        }

        // Phân loại dựa trên lịch ôn
        $lastReviewDate = $schedule->last_review_date
            ?->toDateString();

        $nextReviewDate = $schedule->next_review_date
            ?->toDateString();

        if (
            $lastReviewDate === null
            || $nextReviewDate === null
            || $lastReviewDate > $today
            || $nextReviewDate <= $lastReviewDate
            ||$progressDate !== $lastReviewDate
        ) {
            return self::NEEDS_REVIEW;
        }

        if($lastReviewDate === $today) {
            return self::REVIEWED_TODAY;
        }

        if($nextReviewDate === $today) {
            return self::DUE;
        }

        if($nextReviewDate < $today) {
            return self::OVERDUE;
        }

        return self::NOT_DUE;
    }
}
