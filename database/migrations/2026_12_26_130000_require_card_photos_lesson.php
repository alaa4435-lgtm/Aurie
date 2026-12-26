<?php

use App\Support\LessonUpdater;
use Illuminate\Database\Migrations\Migration;

/**
 * "Photos in your cards" (portfolio Projects guide) is a normal lesson now: it is counted, its "Your turn" is required,
 * and its intro no longer says it can be skipped. What the admin changed is kept and listed.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new LessonUpdater)->apply(['card-photos-required']);
    }

    /**
     * The new values are data: the earlier values are only kept as fingerprints, so this cannot be undone here.
     */
    public function down(): void {}
};
