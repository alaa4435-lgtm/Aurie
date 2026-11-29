<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stage_guides', function (Blueprint $table) {
            $table->id();
            // الدليل يربط بخطوة من نوع guide فقط
            $table->foreignId('stage_id')->unique()->constrained('stages')->cascadeOnDelete();

            $table->text('objective_en');
            $table->text('objective_ar');

            $table->json('concepts_en');
            $table->json('concepts_ar');
            $table->json('requirements_en');
            $table->json('requirements_ar');

            // [{"title_en": "", "title_ar": "", "language": "html", "code": ""}]
            $table->json('examples')->nullable();

            // Diagram keys shown with the guide, e.g. ["element-anatomy"]
            $table->json('illustrations')->nullable();

            // Mini-lessons (see StageGuideSeeder::lesson()); when empty the page uses concepts + examples
            $table->json('lessons')->nullable();

            $table->unsignedSmallInteger('estimated_minutes')->default(15);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stage_guides');
    }
};
