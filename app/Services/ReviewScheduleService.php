<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

class ReviewScheduleService
{
    private const TIMEZONE = 'Asia/Ho_Chi_Minh';    

    private const INTERVALS = [
        'known' => [
            'easy' => 7,
            'medium' => 5,
            'hard' => 1,
        ],

        'unknown' => [
            'easy' => 3,
            'medium' => 2,
            'hard' => 1,
        ],
    ];

    public function getIntervalDays(
        string $status,
        string $difficulty
    ): int {
        if(!isset(self::INTERVALS[$status][$difficulty])) {
            throw new InvalidArgumentException(
                'Invalid review status or difficulty.'
            );
        }
        return self::INTERVALS[$status][$difficulty];
    }

    // Phương thức tính toán ngày ôn
    public function calculateNextReviewDate(
        string $status,
        string $difficulty,
        CarbonImmutable $reviewedAt
    ): string {
        $intervalDays = $this->getIntervalDays(
            $status,
            $difficulty
        );

        $reviewDate = $reviewedAt
            ->setTimezone(self::TIMEZONE)
            ->startOfDay();

        return $reviewDate
            ->addDays($intervalDays)
            ->toDateString();
    }
}
