<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What the admin adds in the content editor, beside the originals. Empty = the original is shown.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stage_guides', function (Blueprint $table) {
            // Lesson order, hidden and added lessons, lessons without "Your turn" (App\Support\GuideLessonPlan)
            $table->json('lesson_plan')->nullable()->after('lessons');
            // The checklist and the title of the last guide screen, in both languages
            $table->json('gate_texts')->nullable()->after('lesson_plan');
        });

        Schema::table('stage_builds', function (Blueprint $table) {
            // To-do items the admin adds to the workspace
            $table->json('added_todos')->nullable()->after('extras');
        });
    }

    public function down(): void
    {
        Schema::table('stage_guides', function (Blueprint $table) {
            $table->dropColumn(['lesson_plan', 'gate_texts']);
        });

        Schema::table('stage_builds', function (Blueprint $table) {
            $table->dropColumn('added_todos');
        });
    }
};
