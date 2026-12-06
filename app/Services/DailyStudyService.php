<?php

namespace App\Services;

use App\Models\DailyStudyGoal;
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

    public function prepareGoal(
        User $user,
        CarbonImmutable $now,
        string $type
    ): ?DailyStudyGoal  {
        if(!$user->exists || $user->getKey() === null) {
            throw new InvalidArgumentException(
                'A persisted user is required.'
            );
        }

        if(!in_array($type, [
            CardClassificationService::NEW, 
            CardClassificationService::DUE,
            CardClassificationService::OVERDUE,
        ], true)) {
            return null;
        }

        $today = $now
            ->setTimezone(self::TIMEZONE)
            ->toDateString();

        $goal = $user->dailyStudyGoals()
            ->where('study_date', $today)
            ->first();

        if($goal !== null){
            return $goal;
        }

        $targets = $this->calculateAvailableTargets($user, $now);
        
        if(
            $targets['target_new_cards'] === 0
            && $targets['target_review_cards'] === 0
        ) {
            return null;
        }

        $targetKey = $type === CardClassificationService::NEW
            ? 'target_new_cards'
            : 'target_review_cards';

        if($targets[$targetKey] === 0){
            return null;
        }

        $goal = new DailyStudyGoal();
        $goal->user_id = $user->getKey();
        $goal->study_date = $today;
        $goal->target_new_cards = $targets['target_new_cards'];
        $goal->target_review_cards = $targets['target_review_cards'];
        $goal->completed_at = null;
        
        return $goal;
    }

    private function calculateAvailableTargets(User $user, CarbonImmutable $now): array{
        $counts = $this->pool->countByType($user, $now);

        return $this->calculateTargets(
            $counts[CardClassificationService::NEW],
            $counts[CardClassificationService::DUE],
            $counts[CardClassificationService::OVERDUE]
        );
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
            $targets = $this->calculateAvailableTargets($user, $now);
        } else {
            $targets = [
                'target_new_cards' =>
                    $goal->target_new_cards,

                'target_review_cards' =>
                    $goal->target_review_cards,
            ];

            $counts = $this->getReviewCounts($goal);

            $newCount = $counts['new'];

            $reviewCount = $counts['due_review'];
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

        private function getReviewCounts(DailyStudyGoal $goal): array {
            $totals = $goal->dailyCardReviews()
                ->selectRaw('task_type, COUNT(*) AS total')
                ->groupBy('task_type')
                ->pluck('total', 'task_type');

            return [
                'new' => (int)$totals->get('new',0),
                'due_review' => (int)$totals->get(
                    'due_review',
                    0
                ),
            ];
        }


        public function hasReachedTargets(
            int $targetNew,
            int $targetReview,
            int $newCount,
            int $reviewCount
        ): bool {
            if(
                min(
                    $targetNew,
                    $targetReview,
                    $newCount,
                    $reviewCount
                ) < 0
            ) {
                throw new InvalidArgumentException(
                    'Targets and counts cannot be negative.'
                );
            }
            return ($targetNew > 0 || $targetReview > 0) 
                && $newCount >= $targetNew
                && $reviewCount >= $targetReview;
        }

        public function prepareCompletion(
            DailyStudyGoal $goal,
            CarbonImmutable $now
        ): bool {
            if(
                !$goal->exists
                || $goal->getKey() === null
                || $goal->study_date?->toDateString()
                    !== $now->setTimezone(self::TIMEZONE)
                        ->toDateString()
            ) {
                throw new InvalidArgumentException(
                    'A persisted goal for today is required.'
                );
            }

            if($goal->completed_at !== null) {
                return false;
            }

            $counts = $this->getReviewCounts($goal);

            if(!$this->hasReachedTargets(
                $goal->target_new_cards,
                $goal->target_review_cards,
                $counts['new'],
                $counts['due_review']
            )) {
                return false;
            }

            $goal->completed_at = $now 
                ->setTimezone('UTC')
                ->format('Y-m-d H:i:s');

            return true;
        }   
}
