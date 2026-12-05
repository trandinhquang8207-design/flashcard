<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

class DailyStudyService
{
    private const TIMEZONE = 'Asia/Ho_Chi_Minh';

    private const NEW_LIMIT = 5;

    private const REVIEW_LIMIT = 3;

    public function __construct(
        private StudyCardPoolService $pool
    ) {}

    public function calculateTargets(
        int $new,
        int $due,
        int $overdue
    ): array {
        if (min($new, $due, $overdue) < 0) {
            throw new InvalidArgumentException(
                'Card counts cannot be negative.'
            );
        }

        return [
            'target_new_cards' => min(
                self::NEW_LIMIT,
                $new
            ),

            'target_review_cards' => min(
                self::REVIEW_LIMIT,
                $due + $overdue
            ),
        ];
    }

    private function buildTask(
        int $target,
        int $count
    ): array {
        return [
            'target' => $target,
            'completed' => min($count, $target),
            'actual_count' => $count,
            'is_applicable' => $target > 0,
            'is_completed' => $target > 0
                && $count >= $target,
        ];
    }

    public function getToday(
        User $user,
        CarbonImmutable $now
    ): array {
        if (!$user->exists || $user->getKey() === null) {
            throw new InvalidArgumentException(
                'A persisted user is required.'
            );
        }

        $today = $now
            ->setTimezone(self::TIMEZONE)
            ->toDateString();

        $goal = $user->dailyStudyGoals()
            ->where('study_date', $today)
            ->first();

        $newCount = 0;
        $reviewCount = 0;

        if ($goal === null) {
            $counts = $this->pool->countByType(
                $user,
                $now
            );

            $targets = $this->calculateTargets(
                $counts[CardClassificationService::NEW],
                $counts[CardClassificationService::DUE],
                $counts[CardClassificationService::OVERDUE]
            );
        } else {
            $targets = [
                'target_new_cards' =>
                    $goal->target_new_cards,

                'target_review_cards' =>
                    $goal->target_review_cards,
            ];

            $totals = $goal->dailyCardReviews()
                ->selectRaw('task_type, COUNT(*) AS total')
                ->groupBy('task_type')
                ->pluck('total', 'task_type');

            $newCount = (int) $totals->get('new', 0);

            $reviewCount = (int) $totals->get(
                'due_review',
                0
            );
        }

        return [
            'study_date' => $today,

            'has_goal' => $goal !== null,

            'new_cards' => $this->buildTask(
                $targets['target_new_cards'],
                $newCount
            ),

            'review_cards' => $this->buildTask(
                $targets['target_review_cards'],
                $reviewCount
            ),

            'is_completed' => $goal !== null
                && $goal->completed_at !== null,
        ];
    }
}
