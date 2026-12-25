<?php

use App\Support\LessonUpdater;
use Illuminate\Database\Migrations\Migration;

/**
 * Makes the owner's rewritten Arabic lesson texts live (guide texts and one workspace hint). A text is updated only
 * while it still holds the earlier seeder value; what the admin changed is kept and listed.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new LessonUpdater)->apply(['rewritten-arabic']);
    }

    /**
     * The new values are data: the earlier values are only kept as fingerprints, so this cannot be undone here.
     */
    public function down(): void {}
};
