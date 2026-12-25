<?php

use App\Support\LessonUpdater;
use Illuminate\Database\Migrations\Migration;

/**
 * Makes PART G live: the optional Stage 0 lesson "The language of your site" goes at the end of the Stage 0 guide
 * (only when it is not there yet), the Stage 0 workspace gets its optional step (only while extras is empty), and
 * the checks that ask for space inside also accept the logical sides (padding-inline-start / -end,
 * margin-inline-start / -end), which right-to-left pages use. What the admin changed is kept and listed.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new LessonUpdater)->apply(['arabic-websites']);
    }

    /**
     * The new values are data: the earlier values are only kept as fingerprints, so this cannot be undone here.
     */
    public function down(): void {}
};
