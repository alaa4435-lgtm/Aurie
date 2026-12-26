<?php

use App\Support\LessonUpdater;
use Illuminate\Database\Migrations\Migration;

/**
 * Makes the looser workspace checks live: hero text in any place (not only centred), project cards with a shadow or a
 * background instead of a border (and the space inside on a <div> around the words), and an auto-fit features grid.
 * The checks of a stage are updated only while they still hold the value before this change; what the admin changed is
 * kept and listed.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new LessonUpdater)->apply(['accept-valid-css']);
    }

    /**
     * The new values are data: the earlier values are only kept as fingerprints, so this cannot be undone here.
     */
    public function down(): void {}
};
