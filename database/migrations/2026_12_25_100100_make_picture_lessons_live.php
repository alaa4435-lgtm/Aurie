<?php

use App\Support\LessonUpdater;
use Illuminate\Database\Migrations\Migration;

/**
 * Makes PART F live: the optional picture lessons go at the end of their guides (only when a lesson with that key is
 * not there yet), and the workspaces get their optional "make it yours" steps (stage_builds.extras, only while it is
 * still empty). See LessonUpdater: what the admin changed is kept and listed.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new LessonUpdater)->apply(['picture-lessons']);
    }

    /**
     * The new values are data: the earlier values are only kept as fingerprints, so this cannot be undone here.
     */
    public function down(): void {}
};
