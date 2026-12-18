<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeckIndexRequest;
use App\Models\Category;
use App\Models\Deck;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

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
}
