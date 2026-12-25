<?php

use App\Support\LessonUpdater;
use Illuminate\Database\Migrations\Migration;

/**
 * Makes PART C live: the starters' body and brand rules, section padding in the lessons and the guide sentences, (see LessonUpdater): a value is updated only
 * while it still holds an earlier seeder value; what the admin changed is kept and listed.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new LessonUpdater)->apply(['one-continuous-page']);
    }

    /**
     * The new values are data: the earlier values are only kept as fingerprints, so this cannot be undone here.
     */
    public function down(): void {}
};
