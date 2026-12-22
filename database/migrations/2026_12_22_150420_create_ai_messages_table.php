<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every question a learner sent to the AI mentor and its answer (App\Services\AiAssistantService).
 * Only "ok" rows count toward the daily limit; the hints of a stage are its "hint" rows.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('stage_id')->constrained()->cascadeOnDelete();
            $table->string('mode', 16);
            $table->unsignedTinyInteger('hint_level')->nullable();
            $table->string('request_summary');
            $table->text('response')->nullable();
            $table->string('status', 16);
            $table->unsignedInteger('latency_ms')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'status', 'created_at']);
            $table->index(['user_id', 'project_id', 'stage_id', 'mode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_messages');
    }
};
