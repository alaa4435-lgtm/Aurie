<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The admin's own code and steps of a guide lesson (added, moved, edited or deleted steps).
 * No row = the lesson as the seeder wrote it. The seeder never touches this table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guide_lesson_structures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stage_id')->constrained()->cascadeOnDelete();
            $table->string('lesson_key', 100);
            $table->json('lines');
            $table->json('steps');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['stage_id', 'lesson_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guide_lesson_structures');
    }
};
