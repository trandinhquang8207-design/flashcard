<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeckIndexRequest;
use App\Models\Category;
use App\Models\Deck;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use App\Services\StudyCardPoolService;
use Carbon\CarbonImmutable;

class DeckController extends Controller
{
    public function index(DeckIndexRequest $request): View|RedirectResponse {
        // Lấy dữ liệu đã vượt qua validation.
        $filters = $request->validated();

        $keyword = trim($filters['q'] ?? '');

        $categoryId = isset($filters['category'])
            ? (int) $filters['category'] : null;

        // 1. Chuẩn hóa từ khóa tìm kiếm.
        // Xử lý các ký tự đặc biệt của SQL LIKE.
        $pattern = '%' . strtr($keyword, [
            '!' => '!!',
            '%' => '!%',
            '_' => '!_',
        ]) . '%';


        // 2. Điều kiện tìm kiếm theo tên danh mục.
        $byName = fn ($q) => $q->whereRaw(
            "name LIKE ? ESCAPE '!'",
            [$pattern]
        );


        // 3. Kiểm tra có danh mục phù hợp với từ khóa hay không.
        // Chỉ xét danh mục có bộ thẻ được phép học.
        $topic = $keyword !== ''
            && Category::query()
                ->where($byName)
                ->whereHas(
                    'decks',
                    fn ($q) => $q->studyable()
                )
                ->exists();


        // 4. Tạo điều kiện tìm kiếm dùng chung.
        $matches = function ($query) use (
            $keyword,
            $pattern,
            $byName,
            $topic
        ) {

            // Chỉ lấy bộ thẻ được phép học.
            $query->studyable();

            // Chỉ tìm kiếm khi có từ khóa.
            if ($keyword !== '') {

                $query->where(function ($q) use (
                    $pattern,
                    $byName,
                    $topic
                ) {

                    // Tìm theo tiêu đề bộ thẻ.
                    $q->whereRaw(
                        "title LIKE ? ESCAPE '!'",
                        [$pattern]
                    )

                    // Hoặc tìm theo tên danh mục.
                    ->orWhereHas(
                        'category',
                        $byName
                    );

                    // Chỉ tìm thêm trong mô tả khi
                    // không có danh mục khớp từ khóa.
                    if (!$topic) {

                        $q->orWhereRaw(
                            "description LIKE ? ESCAPE '!'",
                            [$pattern]
                        );

                    }

                });

            }

        };


        // 5. Lấy danh sách danh mục phù hợp.
        $categories = Category::query()

            // Khi có từ khóa, chỉ hiển thị danh mục
            // chứa bộ thẻ phù hợp.
            ->when(
                $keyword !== '',
                fn ($q) => $q->whereHas(
                    'decks',
                    $matches
                )
            )

            // Đếm số bộ thẻ khớp điều kiện tìm kiếm.
            ->withCount([
                'decks' => $matches
            ])

            // Sắp xếp danh mục theo tên.
            ->orderBy('name')

            ->get();


        // 6. Khởi tạo truy vấn danh sách bộ thẻ.
        $query = Deck::query()

            // Nạp thông tin danh mục.
            ->with('category:id,name')

            // Đếm số thẻ trong từng bộ.
            ->withCount('cards');


        // 7. Áp dụng điều kiện tìm kiếm dùng chung.
        $matches($query);


        // 8. Lọc theo danh mục nếu người dùng đã chọn.
        if ($categoryId !== null) {

            $query->where(
                'category_id',
                $categoryId
            );

        }

        // Chuẩn bị các tham số cần giữ khi phân trang.
        $params = array_filter(
            [
                'q' =>  $keyword,
                'category' => $categoryId,
            ],
            fn($value) => 
                $value !== null &&  $value !== ''
        );
        
        //Sắp xếp và phân trang.
        //Giữ bộ lọc khi người dùng chuyển trang.
        $decks = $query
            ->orderBy('title')
            ->orderBy('id')
            ->paginate(8)
            ->appends($params);

        // Xử lý URL có số trang vượt phạm vi kết quả.
        // Quay về trang đầu và giữ nguyên bộ lọc hiện tại.
        if($decks->currentPage() > $decks->lastPage()) {
            return redirect()->route(
                'decks.index',
                $params
            );
        } 
        
        //Truyền dữ liệu sang giao diện Flashcard
        return view('decks.index', compact(
            'categories',
            'decks',
            'keyword',
            'categoryId'
        ));
    }

    // Hiển thị trang chi tiết bộ thẻ.
    public function show(
        DeckIndexRequest $request,
        Deck $deck,
        StudyCardPoolService $pool
    ): Response {
        
        // Kiểm tra quyền học bằng policy hiện có.
        Gate::authorize('study', $deck);

        // Lấy thông tin danh mục của bộ thẻ
        $deck->load('category:id,name');

        // Xác định thời gian hiện tại.
        $now = CarbonImmutable::now('UTC');


        // Lấy danh sách câu hỏi và dữ liệu học tập
        // của đúng người dùng đang đăng nhập.
        $cards = $pool->cardsFor(
            $request->user(),
            $now
        )

            // Chỉ lấy nội dung mặt trước.
            ->addSelect('front_text')

            // Chỉ lấy thẻ thuộc bộ đang xem.
            ->where('deck_id', $deck->id)

            // Sắp xếp thứ tự học.
            ->orderBy('position')

            ->orderBy('id')

            ->get();


        // Xác định trạng thái từng thẻ.
        $states = $cards->mapWithKeys(
            function ($card) use ($pool, $now) {

                // Phân loại trạng thái học tập.
                $type = $pool->typeOf($card, $now);


                // Nếu dữ liệu không nhất quán.
                if ($type === 'needs_review') {

                    $state = 'needs_review';

                } else {

                    // Lấy trạng thái ghi nhớ.
                    $state = $card
                        ->studyProgress
                        ->first()
                        ?->status;

                    // Xử lý trường hợp chưa có tiến độ.
                    if ($state === null) {

                        $state = $type === 'new'
                            ? 'new'
                            : 'needs_review';

                    }

                }


                // Trả về ID thẻ và trạng thái.
                return [
                    $card->id => $state
                ];

            }
        );


        // Đếm số thẻ đã thuộc.
        $known = $states
            ->filter(fn ($s) => $s === 'known')
            ->count();


        // Đếm số thẻ chưa thuộc.
        $unknown = $states
            ->filter(fn ($s) => $s === 'unknown')
            ->count();


        // Tổng số thẻ đã học hợp lệ.
        $learned = $known + $unknown;
        
        // Giữ lại từ khóa, danh mục và số trang.
        // khi người dùng quay về danh sách.
        $backUrl = route('decks.index', $request->validated()) . '#bo-the';

        //Truyền dữ liệu sang giao diện chi tiết.
        return response()
            ->view('decks.show', compact(
                'deck',
                'cards',
                'states',
                'learned',
                'known',
                'unknown',
                'backUrl',
            ))
            ->header('Cache-Control', 'private, no-store');

    }


}
