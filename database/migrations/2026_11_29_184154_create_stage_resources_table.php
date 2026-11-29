<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stage_resources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stage_id')->constrained('stages')->cascadeOnDelete();
            $table->string('title_en');
            $table->string('title_ar');
            $table->string('url', 2048);
            $table->enum('type', ['article', 'video', 'docs'])->default('article');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['stage_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stage_resources');
    }
};
