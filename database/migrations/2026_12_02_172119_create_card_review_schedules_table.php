<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('card_review_schedules', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            
            $table->foreignId('user_id');
            $table->foreignId('card_id');

            $table->date('next_review_date');
            $table->date('last_review_date');

            $table->timestamps();

            $table->unique(
                ['user_id', 'card_id'],
                'crs_user_card_unique'
            );

            // Hỗ trợ truy vấn các thẻ đến hạn của 1 người dùng.
            $table->index(
                ['user_id', 'next_review_date'],
                'crs_user_next_review_idx'
            );

            //truy vấn và khóa ngoại liên quan đến card_id
            $table->index(
                'card_id',
                'crs_card_id_idx'
            );

            // Ngăn việc xóa tài khoản có dữ liệu lịch ôn mà chưa xử lý các quan hệ liên quan.
            $table->foreign('user_id', 'crs_user_fk')
                ->references('id')
                ->on('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();

            
            $table->foreign('card_id', 'crs_card_restrict_fk')
                ->references('id')
                ->on('cards')
                ->cascadeOnDelete()
                ->restrictOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('card_review_schedules');
    }
};
