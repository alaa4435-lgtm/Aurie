<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')
                ->nullable()
                ->constrained('templates')
                ->cascadeOnDelete(); // NULL = Stage 0 العامة لكل القوالب
            $table->string('title');
            $table->string('slug');
            // Each stage is a guide step (read) then a build step (code)
            $table->enum('kind', ['guide', 'build'])->default('build');
            $table->foreignId('pair_id')
                ->nullable()
                ->constrained('stages')
                ->cascadeOnDelete(); // build step → its guide step
            $table->unsignedInteger('order');
            $table->text('description')->nullable();
            $table->boolean('is_global')->default(false);
            $table->timestamps();

            $table->unique(['template_id', 'slug']);
            $table->index(['template_id', 'order']);
            $table->index(['template_id', 'kind', 'order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stages');
    }
};
