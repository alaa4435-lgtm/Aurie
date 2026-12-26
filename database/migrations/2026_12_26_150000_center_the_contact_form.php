<?php

use App\Support\LessonUpdater;
use Illuminate\Database\Migrations\Migration;

/**
 * The Contact lesson "A tidy form" centers the form and its title (the owner's approved texts, 2026-12-26), and the
 * result page of the next lesson shows the same form. Nothing is required, so finished work still passes. A value is
 * updated only while it still holds the earlier one; what the admin changed is kept and listed.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new LessonUpdater)->apply(['center-contact-form']);
    }

    /**
     * The new values are data: the earlier values are only kept as fingerprints, so this cannot be undone here.
     */
    public function down(): void {}
};
