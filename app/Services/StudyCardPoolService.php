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
}
