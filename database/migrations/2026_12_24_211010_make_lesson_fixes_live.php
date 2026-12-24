<?php

use App\Support\LessonUpdater;
use Illuminate\Database\Migrations\Migration;

/**
 * Makes the PART A footer fixes and the PART B check changes live (see LessonUpdater): a value is updated only
 * while it still holds an earlier seeder value; what the admin changed is kept and listed.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new LessonUpdater)->apply(['fix-lesson-blockers', 'improve-lesson-checks']);
    }

    /**
     * The new values are data: the earlier values are only kept as fingerprints, so this cannot be undone here.
     */
    public function down(): void {}
};
