<?php

namespace App\Http\Controllers;

use App\Models\User;

use App\Services\CardClassificationService as Type;
use App\Services\DailyStudyService;
use App\Services\StudyCardPoolService;

use Carbon\CarbonImmutable;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ReviewController extends Controller
{
    // Khai báo các Service cần sử dụng.
    public function __construct(

        private StudyCardPoolService $pool,

        private DailyStudyService $daily

    ) {}


    // 1. Hiển thị trang Ôn tập.
    public function index(
        Request $request
    ): Response {

        // Lấy thời gian hiện tại.
        $now = CarbonImmutable::now('UTC');

        // Lấy người dùng đang đăng nhập.
        $user = $request->user();


        // Lấy danh sách thẻ cần ôn
        // và lịch ôn sắp tới.
        [$dueCards, $upcoming, $scheduledCards] = $this->queue(
            $user,
            $now,
            false
        );


        // Lấy nhiệm vụ ôn tập hôm nay.
        $task = $this->daily
            ->getToday($user, $now)['review_cards'];


        // Đếm số thẻ quá hạn.
        $overdue = count(

            array_filter(

                $dueCards,

                fn ($card) =>
                    $card['type'] === Type::OVERDUE

            )

        );


        // Truyền dữ liệu sang giao diện.
        return response()->view('review.index', [

            'stats' => [

                // Số thẻ đến hạn hôm nay.
                'due_today' =>
                    count($dueCards) - $overdue,

                // Số thẻ quá hạn.
                'overdue' => $overdue,

                // Tổng thẻ sắp đến hạn.
                'upcoming' => array_sum(
                    array_column($upcoming, 'count')
                ),

            ],


            // Nhiệm vụ ôn tập.
            'mission' => [

                'reviewed' => $task['completed'],

                'target' => $task['target'],

            ],


            // Danh sách thẻ cần ôn.
            'dueCards' => array_merge(
                $dueCards,
                $scheduledCards
            ),


            // Danh sách lịch ôn.
            'upcoming' => $upcoming,

        ])->header(
            'Cache-Control',
            'private, no-store'
        );

    }


    // 2. Bắt đầu hoặc tiếp tục phiên ôn tập.
    // 2. Bắt đầu hoặc tiếp tục phiên ôn tập.
public function study(
    Request $request
): Response|RedirectResponse {

    // 1. Lấy thời gian hiện tại.
    $now = CarbonImmutable::now('UTC');


    // 2. Kiểm tra bộ lọc.
    $validated = $request->validate([

        'filter' => [
            'sometimes',
            'string',
            'in:all,today,overdue',
        ],

    ]);


    // Mặc định lấy toàn bộ thẻ.
    $filter = $validated['filter'] ?? 'all';


    // 3. Lấy danh sách thẻ cần ôn
    // và những thẻ đã được lên lịch.
    [$dueCards, , $scheduledCards] = $this->queue(

        $request->user(),

        $now,

        true

    );


    // 4. Lọc danh sách theo lựa chọn.
    $cards = match ($filter) {

        // Chỉ lấy thẻ đến hạn hôm nay.
        'today' => array_values(

            array_filter(

                $dueCards,

                fn ($card) =>
                    $card['type'] === Type::DUE

            )

        ),


        // Chỉ lấy thẻ quá hạn.
        'overdue' => array_values(

            array_filter(

                $dueCards,

                fn ($card) =>
                    $card['type'] === Type::OVERDUE

            )

        ),


        // Lấy toàn bộ thẻ trong danh sách.
        'all' => array_merge(

            $dueCards,

            $scheduledCards

        ),

    };


    // 5. Xác định đường dẫn quay lại.
    $exitUrl = route('review.index', [

        'filter' => $filter,

    ]);


    // 6. Nếu danh sách trống,
    // quay lại đúng bộ lọc đang chọn.
    if (empty($cards)) {

        return redirect()->to($exitUrl);

    }


    // 7. Xác định tiêu đề phiên ôn.
    $title = match ($filter) {

        'today' => 'Ôn tập thẻ đến hạn hôm nay',

        'overdue' => 'Ôn tập thẻ quá hạn',

        default => 'Ôn tập',

    };


    // 8. Sử dụng lại giao diện học Flashcard.
    return response()->view('study.show', [

        'title' => $title,

        'deckName' => $cards[0]['deck'],

        'cards' => $cards,

        'expectedStudyDate' => $now

            ->setTimezone('Asia/Ho_Chi_Minh')

            ->toDateString(),

        'exitUrl' => $exitUrl,

        'newOnly' => false,

    ])->header(

        'Cache-Control',

        'private, no-store'

    );

}


    // 3. Tạo danh sách thẻ ôn tập.
    private function queue(

        User $user,

        CarbonImmutable $now,

        bool $study

    ): array {

        // Xác định ngày hiện tại theo giờ Việt Nam.
        $today = $now

            ->setTimezone('Asia/Ho_Chi_Minh')

            ->startOfDay();


        // Khởi tạo lịch ôn trong 7 ngày tới.
        $days = [];

        for ($i = 1; $i <= 7; $i++) {

            $date = $today->addDays($i);

            $days[$date->toDateString()] = [

                'label' => $i === 1

                    ? 'Ngày mai'

                    : $date->format('d/m'),

                'count' => 0,
            ];

        }


        // Lấy dữ liệu thẻ theo tài khoản.
        $cards = $this->pool

            ->cardsFor($user, $now)


            // Chỉ lấy thẻ đã có tiến độ.
            ->whereHas(

                'studyProgress',

                fn ($q) => $q->where(
                    'user_id',
                    $user->id
                )

            )


            // Lấy tên bộ thẻ.
            ->with('deck:id,title')


            // Lấy nội dung câu hỏi.
            ->addSelect('front_text')


            // Chỉ lấy đáp án khi bắt đầu ôn.
            ->when(

                $study,

                fn ($q) => $q->addSelect([

                    'back_text',

                    'front_image',

                    'back_image',

                ])

            )


            // Đọc từng nhóm dữ liệu.
            ->lazyById(
                200,
                'cards.id',
                'id'
            );


        // Danh sách các thẻ cần ôn.
        $due = [];

        $scheduledCards = [];


        foreach ($cards as $card) {

            // Phân loại thẻ.
            $type = $this->pool
                ->typeOf($card, $now);


            // Lấy ngày ôn tiếp theo.
            $next = $card

                ->cardReviewSchedules

                ->first()

                ?->next_review_date

                ?->toDateString();


            // Thẻ đã học và đã được lên lịch ôn.
            if (

                in_array($type, [

                    Type::NOT_DUE,

                    Type::REVIEWED_TODAY,

                ], true)

                && $next !== null

                && $next > $today->toDateString()

            ) {

                // Chỉ thống kê lịch khi mở trang Ôn tập.
                if (!$study && isset($days[$next])) {

                    $days[$next]['count']++;

                }


                // Dữ liệu cơ bản của thẻ.
                $scheduledCard = [

                    'id' => $card->id,

                    'front' => $card->front_text,

                    'deck' => $card->deck->title,

                    'next_date' => $next,

                    'overdue_days' => 0,

                ];


                // Khi mở phiên ôn tập,
                // lấy đầy đủ mặt trước, mặt sau và hình ảnh.
                if ($study) {

                    $scheduledCard += $this->pool->studyCard(

                        $card,

                        $now

                    );

                } else {

                    // Trạng thái sử dụng cho bảng Ôn tập.
                    $scheduledCard['type'] = 'scheduled';

                }


                // Thêm vào danh sách thẻ đã lên lịch.
                $scheduledCards[] = $scheduledCard;


                // Không đưa thẻ này vào danh sách đến hạn.
                continue;

            }


            // Bỏ qua những thẻ chưa cần ôn.
            if (!in_array(

                $type,

                [
                    Type::DUE,
                    Type::OVERDUE
                ],

                true

            )) {

                continue;

            }


            // Tính số ngày quá hạn.
            $late = $type === Type::OVERDUE

                ? (int) $today->diffInDays(
                    $next,
                    true
                )

                : 0;


            // Chuẩn bị dữ liệu thẻ cần ôn.
            $due[] = [

                'id' => $card->id,

                'front' => $card->front_text,

                'deck' => $card->deck->title,

                'type' => $type,

                'overdue_days' => $late,

            ] + (

                $study

                    ? $this->pool->studyCard(
                        $card,
                        $now
                    )

                    : []

            );

        }


        // Ưu tiên thẻ quá hạn lâu nhất.
        usort(

            $due,

            fn ($a, $b) =>

                ($b['overdue_days']
                    <=> $a['overdue_days'])

                ?:

                ($a['id'] <=> $b['id'])

        );


        return [

            $due,

            array_values($days),

            $scheduledCards,

        ];

    }

}