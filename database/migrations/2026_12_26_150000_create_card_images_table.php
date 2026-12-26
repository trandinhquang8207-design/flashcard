<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tạo bảng lưu hình ảnh Flashcard
     * trực tiếp trong database.
     */
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE card_images (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,

                card_id BIGINT UNSIGNED NOT NULL,

                side ENUM('front', 'back') NOT NULL,

                mime_type VARCHAR(50) NOT NULL,

                file_size INT UNSIGNED NOT NULL,

                image_data MEDIUMBLOB NOT NULL,

                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

                UNIQUE KEY card_side (card_id, side),

                FOREIGN KEY (card_id)
                    REFERENCES cards(id)
                    ON DELETE CASCADE

            ) ENGINE=InnoDB
        SQL);
    }

    /**
     * Không cho rollback khi bảng vẫn còn ảnh
     * để tránh làm mất dữ liệu.
     */
    public function down(): void
    {
        if (DB::table('card_images')->exists()) {

            throw new RuntimeException(
                'Export and remap card images before rollback.'
            );

        }

        Schema::dropIfExists('card_images');
    }
};