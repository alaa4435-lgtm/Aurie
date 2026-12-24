<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The admin's own preview HTML of a guide lesson: the page a CSS or JavaScript lesson's code runs in.
 * No row = the lesson's own preview_html. The seeder never touches this table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guide_lesson_previews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stage_id')->constrained()->cascadeOnDelete();
            $table->string('lesson_key', 100);
            $table->text('preview_html');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['stage_id', 'lesson_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guide_lesson_previews');
    }
};
