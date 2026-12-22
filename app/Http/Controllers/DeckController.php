<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeckIndexRequest;
use App\Models\Category;
use App\Models\Deck;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\TestSize\Known;

class DeckController extends Controller
{
    public function index(DeckIndexRequest $request): View|RedirectResponse {
        // Lấy dữ liệu đã vượt qua validation.
        $filters = $request->validated();

        $keyword = trim($filters['q'] ?? '');

        $categoryId = isset($filters['category'])
            ? (int) $filters['category'] : null;

        // Đếm toàn bộ bộ thẻ được phép học trong từng danh mục.
        $categories = Category::query()
            ->withCount([
                'decks' => fn($query) => $query->studyable()
            ])
            ->orderBy('name')
            ->get();

        //Lấy bộ thẻ từ kho học chung
        //Nạp sẵn danh mục và số thẻ để Blade
        //Không phải truy vấn riêng từng bộ.
        $query = Deck::query()
            ->studyable()
            ->with('category:id,name')
            ->withCount('cards');

        //Lọc bộ thẻ theo danh mục được chọn.
        if($categoryId !== null) {
            $query->where('category_id', $categoryId);
        }

        // Tìm kiếm theo tên hoặc mô tả.
        // Nhóm 2 điều kiện OR để không bỏ qua giới hạn kho học
        if($keyword !== '') {
            
            //Xử lý những ký tự đặc biệt của LIKE
            $term = strtr($keyword, [
                '!' => '!!',
                '%' => '!%',
                '_' => '!_',
            ]);

            // Tìm từ khóa đặc biệt
            $pattern = '%' .$term .'%';

            //Sử dụng tham số ràng buộc.
            // Nhóm OR để giữ nguyên điều kiện kho học.
            $query->whereRaw(
                "(title LIKE ? ESCAPE '!' 
                    OR description LIKE ? ESCAPE '!')",
                [$pattern, $pattern]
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
        Deck $deck
    ): Response {
        
        // Kiểm tra quyền học bằng policy hiện có.
        Gate::authorize('study', $deck);

        // Lấy thông tin danh mục của bộ thẻ
        $deck->load('category:id,name');

        // Lấy danh sách câu hỏi theo thứ tứ học.
        // Chưa cần lấy đáp án tại màn hình chi tiết.
        $cards = $deck->cards()
            ->orderBy('position')
            ->orderBy('id')
            ->get([
                'id', 
                'front_text'
            ]);

        // Lấy tiến độ học tập của user đang đăng nhập
        // Chỉ tính những lần học hợp lệ.
        $states = $request->user()
            ->studyProgress()
            ->whereIn('card_id', $cards->modelKeys())
            ->whereIn('status', ['Known', 'unknown'])
            ->where('review_count', '>', 0)
            ->where('last_reviewed_at', '<=', now('UTC'))
            ->pluck('status', 'card_id');

        // Tổng số thẻ đã học
        $learned = $states->count();

        // Tổng số thẻ đã thuộc.
        $known = $states->filter(fn ($status) => $status === 'known')
            ->count();

        // Tổng số thẻ đã học nhưng chưa thuộc.
        $unknown = $learned - $known;
        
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
