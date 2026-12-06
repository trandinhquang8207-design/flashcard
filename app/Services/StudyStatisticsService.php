<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

class StudyStatisticsService
{
    private const TIMEZONE = 'Asia/Ho_Chi_Minh';
    public function __construct(
        private StudyCardPoolService $pool
    ) {}

    public function calculateRememberedRate(int $known, int $unknown): float {
        if(min($known, $unknown) <0) {
            throw new InvalidArgumentException(
                'Card counts cannot be negative.'
            );
        }

        $total = $known + $unknown;

        return $total === 0 ? 0.0 : round($known / $total*100, 2);
    }

    public function getForUser(User $user, CarbonImmutable $now): array {
        if(!$user->exists || $user->getKey() === null) {
            throw new InvalidArgumentException(
                'A persisted user is required.'
            );
        }

        $today = $now
            ->setTimezone(self::TIMEZONE)
            ->toDateString();

        $learned = $this->pool->countLearnedByStatus($user, $now);

        $counts = $this->pool->countByType($user, $now);

        $known = $learned['known'];
        $unknown = $learned['unknown'];

        $completedDays = $user->dailyStudyGoals()
            ->whereNotNull('completed_at')
            ->where('study_date', '<=', $today)
            ->count();

        return [
            'study_date' => $today,
            'learned_cards' => $known + $unknown,
            'known_cards' => $known,
            'unknown_cards' => $unknown,
            'new_cards' => $counts[CardClassificationService::NEW],
            'due_cards' => $counts[CardClassificationService::DUE] + $counts[CardClassificationService::OVERDUE],
            'completed_days' => $completedDays,
            'remembered_rate' => $this->calculateRememberedRate($known, $unknown),
        ];
    }

    // Xác định ngày bắt đầu và kết thúc của bộ lọc thống kê.
    public function resolveHistoryRange(
        string $period,
        CarbonImmutable $now,
        ?string $from = null,
        ?string $to = null
    ): array {
        $today = $now
            ->setTimezone(self::TIMEZONE)
            ->startOfDay();

        $todayDate = $today->toDateString();

        if($period === 'custom') {
            if($from === null || $to === null) {
                throw new InvalidArgumentException(
                    'Both dates are required.'
                );
            }

            $start = $this->parseHistoryDate($from);

            $end = $this->parseHistoryDate($to);

            if(
                $start->greaterThan($end)
                || $end->greaterThan($today)
            ) {
                throw new InvalidArgumentException(
                    'Invalid history date range.'
                );
            }

            return [
                'from' => $start->toDateString(),
                'to' => $end->toDateString(),
            ];
        }

        if($from !== null || $to !== null) {
            throw new InvalidArgumentException(
                'Dates are only allowed for custom periods.'
            );
        }

        $start = match($period) {
            'today' => $todayDate,
            '7_days' => $today
                ->subDays(6)
                ->toDateString(),
            '30_days' => $today
                ->subDays(29)
                ->toDateString(),
            'all' => null,

            default => throw new InvalidArgumentException(
                'Invalid history period.'
            ),
        };

        return [
            'from' => $start,
            'to' => $todayDate,
        ];
    }

    // Hỗ trợ resolveHistoryRange() kiểm tra ngày do user chọn.
    private function parseHistoryDate(string $date): CarbonImmutable {
        if(!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)) {
            throw new InvalidArgumentException(
                'Invalid study date.'
            );
        }

        [$year, $month, $day] = array_map('intval', explode('-', $date));

        if(!checkdate($month, $day, $year)) {
            throw new InvalidArgumentException('Invalid study date.');
        }

        return CarbonImmutable::parse($date, self::TIMEZONE)->startOfDay();
    }

    //Phương thức chính để lấy lịch sử
    public function getHistory(User $user,
    CarbonImmutable $now,
    string $period = '7_days',
    ?string $from = null,
    ?string $to = null): array {
        if(!$user-> exists || $user->getKey() === null){
            throw new InvalidArgumentException('A persisted user is required.');
        }
        
        //Xác định khoảng ngày.
        $range = $this->resolveHistoryRange(
            $period,
            $now,
            $from,
            $to
        );

        //Xây dựng truy vấn database
        $query = $user->dailyStudyGoals()
            ->select([
                'id', 'study_date', 'completed_at'
            ])
            ->where('study_date', '<=', $range['to']);

        if($range['from'] !== null) {
            $query->where('study_date', '>=', $range['from']);
        }

        // Đếm hoạt động bằng withCount()
        //withCount: cho phép đếm số bản ghi thuộc Relationship mà không cần tải toàn bộ các Model liên quan.
        $goals = $query->withCount([
            'dailyCardReviews as learned_new_cards' => fn($query) =>
                $query->where('task_type', 'new'),

            'dailyCardReviews as reviewed_due_cards' => fn($query) =>
                $query->where('task_type', 'due_review'),
        ])->orderBy('study_date')->get();

        $days = [];
        $totalNew = 0;
        $totalReview = 0;
        $completedDays = 0;

        // Duyệt danh sách mục tiêu ngày.
        foreach($goals as $goal) {
            $new = (int) $goal->learned_new_cards;
            $review = (int) $goal->reviewed_due_cards;
            $completed = $goal->completed_at !== null;
            $totalNew += $new;
            $totalReview += $review;
            $completedDays += (int) $completed;

            $days[] = [
                'study_date' =>
                    $goal->study_date->toDateString(),
                'learned_new_cards' => $new,
                'reviewed_due_cards' => $review,
                'total_activities' => $new + $review,
                'is_completed' => $completed,
            ];
        }

        return [
            'period' => $period,
            'from' => $range['from'],
            'to' => $range['to'],
            'learned_new_cards' => $totalNew,
            'reviewed_due_cards' => $totalReview,
            'total_activities' => $totalNew + $totalReview,
            'completed_days' => $completedDays,
            'days' => $days,
        ];
    }

    //Tổng hợp tỷ lệ theo category
    public function getCategoryProgress(User $user, CarbonImmutable $now): array {
        $categories = $this->pool
            ->countLearnedByCategory($user, $now);
        
        $result = [];

        foreach($categories as $category) {
            $known = $category['known_cards'];
            $unknown = $category['unknown_cards'];

            $result[] = [
                'category_id' => $category['category_id'],
                'category_name' => $category['category_name'],
                'learned_cards' => $known + $unknown,
                'known_cards' => $known,
                'unknown_cards' => $unknown,
                'remembered_rate' => $this->calculateRememberedRate($known, $unknown),
            ];
        }
        return $result;
    }
}
