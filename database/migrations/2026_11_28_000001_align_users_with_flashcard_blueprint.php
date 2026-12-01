<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void
    {
        // Do not silently truncate existing names.
        if (DB::table('users')->whereRaw('CHAR_LENGTH(name) > ?', [150])->exists()) {
            throw new RuntimeException('Existing user names exceed 150 characters. Resolve before migrating.');
        }
        Schema::table('users', function (Blueprint $table) {
            $table->string('name', 150)->change();
            $table->dateTime('email_verified_at')->nullable()->change();
            $table->string('role', 20)->default('user');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('name', 255)->change();
            $table->timestamp('email_verified_at')->nullable()->change();
            $table->dropColumn('role');
        });
    }
};
