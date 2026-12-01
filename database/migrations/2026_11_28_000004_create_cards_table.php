<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('cards', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('deck_id')->constrained('decks')->restrictOnDelete();
            $table->text('front_text');
            $table->text('back_text');
            $table->string('front_image', 255)->nullable();
            $table->string('back_image', 255)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->index(['deck_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cards');
    }
};
