<?php

namespace App\Http\Controllers;

use App\Models\Card;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CardImageController extends Controller
{
    /**
     * Truy xuất hình ảnh Flashcard từ database.
     */
    public function __invoke(string $image): Response
    {
        // 1. Lấy thông tin cơ bản của ảnh.
        // Chưa lấy dữ liệu nhị phân ở bước này.
        $row = DB::table('card_images')
            ->select(
                'card_id',
                'side',
                'mime_type'
            )
            ->find($image);

        // 2. Kiểm tra ảnh có tồn tại không.
        abort_unless($row, 404);

        // 3. Lấy Flashcard sở hữu hình ảnh.
        $card = Card::findOrFail($row->card_id);

        // 4. Lấy bộ thẻ.
        $deck = $card->deck;

        // 5. Kiểm tra liên kết giữa ảnh và Flashcard.
        abort_unless(
            $deck &&
            $card->{$row->side . '_image'} === 'db:' . $image,
            404
        );

        // 6. Kiểm tra quyền xem bộ thẻ.
        Gate::authorize('view', $deck);

        // 7. Đọc nội dung nhị phân của ảnh.
        $bytes = DB::table('card_images')
            ->where('id', $image)
            ->value('image_data');

        abort_if($bytes === null, 404);

        // 8. Trả ảnh về trình duyệt.
        return response($bytes, 200, [
            'Content-Type' => $row->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}