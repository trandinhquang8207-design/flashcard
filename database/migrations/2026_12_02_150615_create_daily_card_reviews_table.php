<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE daily_card_reviews (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                daily_study_goal_id BIGINT UNSIGNED NOT NULL,
                card_id BIGINT UNSIGNED NULL,
                task_type VARCHAR(20) NOT NULL,
                first_reviewed_at DATETIME NOT NULL,
                created_at TIMESTAMP NULL,
                updated_at TIMESTAMP NULL,
                PRIMARY KEY (id),
                UNIQUE KEY dcr_goal_card_unique (daily_study_goal_id, card_id),
                KEY dcr_card_id_idx (card_id),
                CONSTRAINT dcr_goal_fk
                    FOREIGN KEY (daily_study_goal_id)
                    REFERENCES daily_study_goals(id)
                    ON DELETE RESTRICT
                    ON UPDATE RESTRICT,
                CONSTRAINT dcr_card_fk
                    FOREIGN KEY (card_id)
                    REFERENCES cards(id)
                    ON DELETE SET NULL
                    ON UPDATE RESTRICT,
                CONSTRAINT dcr_task_type_valid
                    CHECK (
                        task_type IN ('new', 'due_review')
                    )
            ) ENGINE = InnoDB
                DEFAULT CHARACTER SET utf8mb4
                COLLATE utf8mb4_unicode_ci
        SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_card_reviews');
    }
};
