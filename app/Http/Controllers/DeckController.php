<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeckIndexRequest;
use App\Models\Category;
use App\Models\Deck;
use Illuminate\View\View;

class DeckController extends Controller
{
    public function index(DeckIndexRequest $request): View {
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
            $query->whereAny(
                ['title','description'],
                'like',
                "%($keyword)%"
            );
        }
        
        //Sắp xếp và phân trang.
        //Giữ bộ lọc khi người dùng chuyển trang.
        $decks = $query
            ->orderBy('title')
            ->orderBy('id')
            ->paginate(8)
            ->appends(
                $request->safe()->only(['q', 'category'])
            );

        //Truyền dữ liệu sang giao diện Flashcard
        return view('decks.index', compact(
            'categories',
            'decks',
            'keyword',
            'categoryId'
        ));
    }
}
