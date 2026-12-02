<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $driver = DB::getConnection()->getDriverName();

        if(!in_array($driver, ['mysql', 'pgsql'])) {
            throw new RuntimeException('My SQL Or MariaDB');
        }

        $version = (string) DB::selectOne('SELECT VERSION() AS version')->version;

        $isMariaDB = stripos($version, 'MariaDB') !== false;
        
        if(!preg_match(
            '/^(?:5\.5\.5-)?(\d+\.\d+\.\d+)/',
            $version,
            $match
        )) {
            throw new RuntimeException(
                'Cannot detect database version.'
            );
        }

        $minimumVersion = $isMariaDB ? '10.3.0' : '8.0.16';
        if(version_compare($match[1], $minimumVersion, '<')) {
            throw new RuntimeException(
                'Unsupported database version.'
            );
        }

        if($isMariaDB) {
            $checkEnabled = DB::selectOne(
                'SELECT @@SESION.check_constraint_checks AS enabled'
            )->enabled;

            if((int) $checkEnabled !== 1) {
                throw new RuntimeException (
                    'CHECK constraints must be enabled.'
                );
            }
        }
// cho phép viết một chuỗi dài nhiều dòng mà không phải nối từng chuỗi.
        DB::statement(<<<'SQL'
            CREATE TABLE daily_study_goals (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                user_id BIGINT UNSIGNED NOT NULL,
                study_date DATE NOT NULL,
                target_new_cards INT UNSIGNED NOT NULL DEFAULT 0,
                target_review_cards INT UNSIGNED NOT NULL DEFAULT 0,
                completed_at DATETIME NULL, 
                created_at TIMESTAMP NULL,
                updated_at TIMESTAMP NULL,
                PRIMARY KEY (id),
                UNIQUE KEY dsg_user_date_unique (user_id, study_date),
                KEY dsg_user_completed_date_idx (user_id, compledted_at, sutdy_date),
                CONSTRAINT dsg_user_fk FOREIGN KEY (user_id) REFRENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
                CONSTRAINT dsg_target_positive CHECK (target_new_cards > 0 OR target_review_cards >= 0)
            ) ENGINE = InnoDB 
                DEFAULT CHARACTER SET utf8mb4
                COLLATE utf8b4_unicode_ci

        SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_study_goals');
    }
};
