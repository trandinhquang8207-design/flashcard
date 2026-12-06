<?php

namespace App\Services;

use App\Models\Card;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

class StudyCardPoolService
{
    private const TIMEZONE = 'Asia/Ho_Chi_Minh';

    public function __construct(
        private CardClassificationService $classifier
    ) {}

    private function eligibleCardsQuery(int $userId): Builder {
        return Card::query()
            ->select(['cards.id', 'cards.deck_id'])
            ->whereHas('deck', function($deck) use ($userId) {
                $deck->where(function($access) use ($userId) {
                    $access->where('user_id', $userId)
                        ->orWhere(function($shared) {
                            $shared->where('visibility', 'public')
                                ->where('status', 'published');
                        });
                });
            });
    } 

    public function countByType(
        User $user,
        CarbonImmutable $now
    ): array {
        if(!$user->exists || $user->getKey() === null) {
            throw new InvalidArgumentException(
                'A persisted user is required.'
            );
        }

        $userId = $user->getKey();

        $today = $now
            ->setTimezone(self::TIMEZONE)
            ->toDateString();

        $counts = array_fill_keys([
            CardClassificationService::NEW,
            CardClassificationService::DUE,
            CardClassificationService::OVERDUE,
            CardClassificationService::NOT_DUE,
            CardClassificationService::REVIEWED_TODAY,
            CardClassificationService::NEEDS_REVIEW,
        ], 0);

        $this->eligibleCardsQuery($userId)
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
            ->chunkById(200, function ($cards) use (&$counts, $now) {
                foreach($cards as $card) {
                    $type = $this->classifier->classify(
                        $card->studyProgress->first(),
                        $card->cardReviewSchedules->first(),
                        $now,
                        (bool) $card->reviewed_today
                    );
                    $counts[$type]++;
                }
            }, 'cards.id', 'id');

            return $counts;
    }

    //Truy vấn tiến độ hợp lệ.
    private function learnedProgressQuery(User $user, CarbonImmutable $now): Builder {
        if(!$user->exists || $user->getKey() === null) {
            throw new InvalidArgumentException('A persisted user is required.');
        }

        $eligibleCardIds = $this->eligibleCardsQuery((int)$user->getKey())->select('cards.id');
        return $user->studyProgress()->getQuery()
            ->whereIn('study_progress.card_id', $eligibleCardIds)
            ->whereIn('study_progress.status', ['known', 'unknown'])
            ->where('study_progress.review_count', '>', 0)
            ->whereNotNull('study_progress.last_reviewed_at')
            ->where('study_progress.last_reviewed_at', '<=', $now->setTimezone('UTC')->format('Y-m-d H:i:s'));
    }
    // phương thức đếm trạng thái ghi nhớ.
    public function countLearnedByStatus(User $user, CarbonImmutable $now): array {
        $totals = $this->learnedProgressQuery($user, $now)
            ->selectRaw(
                'study_progress.status, COUNT(*) AS total'
            )
            ->groupBy('study_progress.status')
            ->pluck('total','status');

        return [
            'known' => (int)$totals->get('known', 0),
            'unknown' => (int)$totals->get('unknown', 0),
        ];
    }

    public function countLearnedByCategory(User $user, CarbonImmutable $now): array{
        $rows = $this->learnedProgressQuery($user, $now)
            ->join(
                'cards', 'cards.id', '=', 'study_progress.card_id'
            )
            ->join(
                'decks', 'decks.id', '=', 'cards.deck_id'
            )
            //Vẫn lấy dữ liệu nếu bộ thẻ chưa có Category
            ->leftJoin(
                'categories', 'categories.id', '=', 'decks.category_id'
            )
        
            // Đếm thẻ theo trạng thái và chủ đề.
            ->selectRaw(
                'categories.id AS category_id,
                categories.name AS category_name'
            )
            ->selectRaw(
                'SUM(CASE WHEN study_progress.status = ?
                    THEN 1 ELSE 0 END) AS known_cards',
                ['known']
            )
            ->selectRaw(
                'SUM(CASE WHEN study_progress.status = ?
                    THEN 1 ELSE 0 END) AS unknown_cards',
                ['unknown']
            )
            ->groupBy('categories.id', 'categories.name')
            ->orderBy('categories.name')
            ->orderBy('categories.id')
            ->toBase()
            ->get();
    //Chuẩn hóa dữ liệu trả về
        $categories = [];
        
        foreach($rows as $row) {
            $categories[] = [
                'category_id' => $row->category_id === null
                    ? null
                    : (int) $row->category_id,

                'category_name' => $row->category_name
                    ?? 'Chưa phân loại',
                'known_cards' => (int) $row->known_cards,
                'unknown_cards' => (int) $row->unknown_cards,
            ];
        }
        return $categories;

    }
}
