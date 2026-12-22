<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The full code the admin wrote by hand for a lesson's file ("Unlocked" in the Lessons tab).
 * Null = the full code is built from the steps.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guide_lesson_structures', function (Blueprint $table) {
            $table->longText('manual_code')->nullable()->after('steps');
        });
    }

    public function down(): void
    {
        Schema::table('guide_lesson_structures', function (Blueprint $table) {
            $table->dropColumn('manual_code');
        });
    }
};
