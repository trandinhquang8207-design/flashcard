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

    // Lấy những thẻ thuộc bộ thẻ được phép học.
    private function eligibleCardsQuery(): Builder
    {
        return Card::query()

            ->select([
                'cards.id',
                'cards.deck_id'
            ])

            ->whereHas(
                'deck',
                fn ($q) => $q->studyable()
            );
    }

    // Lấy dữ liệu thẻ theo tài khoản
    // và ngày học hiện tại.
    public function cardsFor(
        User $user,
        CarbonImmutable $now
    ): Builder {

        // Xác định ngày hiện tại theo giờ Việt Nam.
        $today = $now
            ->setTimezone(self::TIMEZONE)
            ->toDateString();


        // Điều kiện lấy dữ liệu của đúng người dùng.
        $mine = fn ($q) => $q->where(
            'user_id',
            $user->getKey()
        );


        // Lấy các thẻ được phép học.
        return $this->eligibleCardsQuery()

            // Nạp tiến độ và lịch ôn của người dùng.
            ->with([
                'studyProgress' => $mine,

                'cardReviewSchedules' => $mine,
            ])

            // Kiểm tra thẻ đã được đánh giá
            // trong ngày hôm nay hay chưa.
            ->withExists([

                'dailyCardReviews as reviewed_today' =>

                    fn ($q) => $q->whereHas(

                        'dailyStudyGoal',

                        fn ($goal) => $mine($goal)
                            ->where('study_date', $today)

                    ),

            ]);

    }

    // Xác định trạng thái học tập của một thẻ.
    public function typeOf(
        Card $card,
        CarbonImmutable $now
    ): string {

        return $this->classifier->classify(

            // Tiến độ học tập.
            $card->studyProgress->first(),

            // Lịch ôn tập.
            $card->cardReviewSchedules->first(),

            // Thời điểm hiện tại.
            $now,

            // Đã được đánh giá hôm nay hay chưa.
            (bool) $card->reviewed_today

        );

    }

    // Chuẩn bị dữ liệu hiển thị cho một Flashcard.
    public function studyCard(
        Card $card,
        CarbonImmutable $now
    ): array {

        // Xác định trạng thái hiện tại.
        $type = $this->typeOf($card, $now);

        return [

            // Thông tin thẻ.
            'id' => $card->id,

            'front_text' => $card->front_text,

            'back_text' => $card->back_text,

            'front_image' => $card->front_image,

            'back_image' => $card->back_image,


            // Trạng thái học tập.
            'type' => $type,


            // Ngày ôn tiếp theo.
            'next_date' => $card
                ->cardReviewSchedules
                ->first()
                ?->next_review_date
                ?->toDateString(),


            // Kiểm tra thẻ có được phép
            // đánh giá ngay hay không.
            'can_evaluate' => in_array(
                $type,
                [
                    CardClassificationService::NEW,

                    CardClassificationService::DUE,

                    CardClassificationService::OVERDUE,
                ],
                true
            ),

        ];

    }

    // Đếm số lượng thẻ theo từng trạng thái.
    public function countByType(
        User $user,
        CarbonImmutable $now
    ): array {

        // Kiểm tra tài khoản có tồn tại trong database.
        if (!$user->exists || $user->getKey() === null) {

            throw new InvalidArgumentException(
                'A persisted user is required.'
            );

        }


        // Khởi tạo bộ đếm với giá trị mặc định bằng 0.
        $counts = array_fill_keys([

            CardClassificationService::NEW,

            CardClassificationService::DUE,

            CardClassificationService::OVERDUE,

            CardClassificationService::NOT_DUE,

            CardClassificationService::REVIEWED_TODAY,

            CardClassificationService::NEEDS_REVIEW,

        ], 0);


        // Lấy dữ liệu thẻ của người dùng.
        $this->cardsFor($user, $now)

            // Xử lý từng nhóm 200 thẻ.
            ->chunkById(
                200,

                function ($cards) use (&$counts, $now) {

                    foreach ($cards as $card) {

                        // Xác định trạng thái và tăng bộ đếm.
                        $counts[
                            $this->typeOf($card, $now)
                        ]++;

                    }

                },

                'cards.id',

                'id'
            );


        return $counts;

    }

    //Truy vấn tiến độ hợp lệ.
    private function learnedProgressQuery(User $user, CarbonImmutable $now): Builder {
        if(!$user->exists || $user->getKey() === null) {
            throw new InvalidArgumentException('A persisted user is required.');
        }

        $eligibleCardIds = $this->eligibleCardsQuery()->select('cards.id');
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
