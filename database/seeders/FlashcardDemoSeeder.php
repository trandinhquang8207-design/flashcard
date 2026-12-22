<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Deck;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class FlashcardDemoSeeder extends Seeder
{
    public function run(): void
    {
        // Chỉ cho phép DB local của dự án
        // hoặc bộ thử SQLite trong RAM.
        $db = DB::connection();

        $local = app()->environment('local')
            && $db->getDatabaseName() === 'flashcard'
            && in_array(
                $db->getDriverName(),
                ['mysql', 'mariadb'],
                true
            );

        $test = app()->environment('testing')
            && $db->getDriverName() === 'sqlite'
            && $db->getDatabaseName() === ':memory:';

        if (!$local && !$test) {
            throw new RuntimeException(
                'Sai môi trường hoặc database.'
            );
        }

        // Đọc dữ liệu kiến thức IT từ file JSON.
        $data = json_decode(
            file_get_contents(__DIR__.'/flashcard-it.json'),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $rows = collect($data['decks']);

        // Kiểm tra cấu trúc bộ dữ liệu mẫu.
        if (
            count($data['categories']) !== 6
            || $rows->count() !== 17
            || $rows->pluck('slug')->unique()->count() !== 17
            || $rows->where('mode', 'visible')->count() !== 14
        ) {
            throw new RuntimeException(
                'Kiểm tra lại tệp dữ liệu IT.'
            );
        }

        // Nếu có lỗi, hoàn tác toàn bộ lần ghi dữ liệu.
        $added = DB::transaction(function () use ($data, $rows) {

            // Nếu có nhiều Admin, chọn ID bằng
            // biến môi trường PowerShell.
            $id = getenv('FLASHCARD_ADMIN_ID');

            $query = User::where('role', 'admin');

            if ($id !== false && $id !== '') {

                if (!ctype_digit($id)) {
                    throw new RuntimeException(
                        'ID Admin phải là số.'
                    );
                }

                $query->whereKey((int) $id);
            }

            $admins = $query
                ->lockForUpdate()
                ->limit(2)
                ->get();

            // Yêu cầu xác định được đúng một Admin.
            if (
                $admins->count() !== 1
                || $admins->first()->role !== 'admin'
            ) {
                throw new RuntimeException(
                    'Cần chọn đúng một Admin hiện có.'
                );
            }

            $admin = $admins->first();

            // Thống kê số bản ghi được thêm mới.
            $added = [
                'categories' => 0,
                'decks' => 0,
                'cards' => 0,
            ];

            // ==========================================
            // 1. TẠO DANH MỤC
            // ==========================================

            foreach ($data['categories'] as $slug => $info) {

                // Kiểm tra trùng slug hoặc tên danh mục.
                $found = Category::where('slug', $slug)
                    ->orWhere('name', $info['name'])
                    ->lockForUpdate()
                    ->get();

                $cat = $found->first();

                // Dừng nếu dữ liệu cũ không khớp.
                if (
                    $found->count() > 1
                    || (
                        $cat && (
                            $cat->slug !== $slug
                            || $cat->name !== $info['name']
                        )
                    )
                ) {
                    throw new RuntimeException(
                        "Trùng tên hoặc slug danh mục $slug"
                    );
                }

                // Chỉ tạo danh mục nếu chưa tồn tại.
                if (!$cat) {

                    $cat = Category::create([
                        'slug' => $slug,
                        'name' => $info['name'],
                        'description' => $info['description'],
                    ]);

                    $added['categories']++;
                }

                // Lưu ID thực tế để sử dụng khi tạo bộ thẻ.
                $ids[$slug] = $cat->id;
            }

            // ==========================================
            // 2. CHUẨN BỊ BỘ THẺ VÀ THẺ HỌC
            // ==========================================

            foreach ($rows as $row) {

                $mode = $row['mode'];
                $slug = $row['slug'];

                // Kiểm tra dữ liệu trước khi ghi.
                if (
                    !in_array(
                        $mode,
                        ['visible', 'private', 'draft', 'trashed'],
                        true
                    )
                    || !isset($ids[$row['category']])
                    || !str_starts_with($slug, 'fc18-')
                    || count($row['cards']) !== (
                        $mode === 'visible' ? 5 : 1
                    )
                ) {
                    throw new RuntimeException(
                        "Sai dữ liệu bộ $slug"
                    );
                }

                // Chuẩn bị thông tin bộ thẻ.
                $fields = [
                    'slug' => $slug,
                    'title' => $row['title'],

                    'category_id' => $ids[$row['category']],

                    'description' => $row['description'],

                    'visibility' => $mode === 'private'
                        ? 'private'
                        : 'public',

                    'status' => $mode === 'draft'
                        ? 'draft'
                        : 'published',
                ];

                $cards = [];

                // Chuẩn bị danh sách thẻ học.
                foreach ($row['cards'] as [$front, $back]) {

                    if (blank($front) || blank($back)) {
                        throw new RuntimeException(
                            "Thẻ thiếu nội dung trong $slug"
                        );
                    }

                    $cards[] = [
                        'position' => count($cards) + 1,
                        'front_text' => $front,
                        'back_text' => $back,
                    ];
                }

                // ======================================
                // 3. KIỂM TRA DỮ LIỆU ĐÃ TỒN TẠI
                // ======================================

                // Kiểm tra cả bộ thẻ đã xóa mềm.
                $matches = Deck::withTrashed()
                    ->where('slug', $slug)
                    ->orWhere('title', $row['title'])
                    ->lockForUpdate()
                    ->get();

                if ($deck = $matches->first()) {

                    // Lấy các thẻ đang có trong bộ.
                    $old = $deck->cards()
                        ->orderBy('position')
                        ->lockForUpdate()
                        ->get([
                            'position',
                            'front_text',
                            'back_text',
                        ])
                        ->toArray();

                    // Nếu nội dung cũ khác dữ liệu mẫu
                    // thì dừng để bảo vệ dữ liệu hiện có.
                    if (
                        $matches->count() !== 1
                        || $deck->user_id != $admin->id
                        || $deck->only(array_keys($fields)) != $fields
                        || $deck->trashed() !== ($mode === 'trashed')
                        || $old !== $cards
                    ) {
                        throw new RuntimeException(
                            "Xung đột $slug. Giữ nguyên dữ liệu cũ."
                        );
                    }

                    // Bộ thẻ đã tồn tại và đúng nội dung.
                    // Bỏ qua để tránh tạo dữ liệu trùng.
                    continue;
                }

                // ======================================
                // 4. TẠO BỘ THẺ
                // ======================================

                // Tạo bản nháp trước thông qua quan hệ User.
                $deck = $admin->decks()->make(
                    array_merge(
                        $fields,
                        ['status' => 'draft']
                    )
                );

                // Chỉ đánh dấu xóa mềm bộ mẫu mới.
                if ($mode === 'trashed') {
                    $deck->deleted_at = now();
                }

                $deck->save();

                // ======================================
                // 5. TẠO THẺ HỌC
                // ======================================

                // Laravel tự gán deck_id qua quan hệ.
                $deck->cards()->createMany($cards);

                // Xuất bản sau khi đã tạo thẻ hợp lệ.
                if ($fields['status'] === 'published') {
                    $deck->status = 'published';
                    $deck->save();
                }

                // Cập nhật số lượng bản ghi đã thêm.
                $added['decks']++;
                $added['cards'] += count($cards);
            }

            return $added;
        });

        // Hiển thị kết quả trên Terminal.
        $this->command?->info(
            'Đã thêm '.json_encode($added)
        );
    }
}