<?php

use App\Support\LessonUpdater;
use Illuminate\Database\Migrations\Migration;

/**
 * The owner's approved texts (2026-12-26): the form lessons say that the form is for practice, the hero and card goals
 * name every accepted way, and the final Arabic of the looser checks (2026_12_26_120000 runs first). A value is updated
 * only while it still holds the earlier one; what the admin changed is kept and listed.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new LessonUpdater)->apply(['approved-lesson-texts']);
    }

    /**
     * The new values are data: the earlier values are only kept as fingerprints, so this cannot be undone here.
     */
    public function down(): void {}
};
