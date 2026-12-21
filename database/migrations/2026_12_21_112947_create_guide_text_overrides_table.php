<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The admin's edits of guide lesson text. The seeder keeps the lessons (structure, code and default text);
 * a row here replaces one text of one lesson in one language. The seeder never touches this table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guide_text_overrides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stage_id')->constrained()->cascadeOnDelete();
            $table->string('lesson_key', 100);
            $table->string('block_key', 40);
            $table->string('field', 20);
            $table->string('locale', 2);
            $table->text('text');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['stage_id', 'lesson_key', 'block_key', 'field', 'locale'], 'guide_text_overrides_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guide_text_overrides');
    }
};
