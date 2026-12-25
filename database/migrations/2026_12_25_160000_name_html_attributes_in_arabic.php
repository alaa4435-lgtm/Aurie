<?php

use App\Support\LessonUpdater;
use Illuminate\Database\Migrations\Migration;

/**
 * Makes three Arabic guide texts live: an HTML attribute is "سمة" (never "خاصية", which is a CSS property), the
 * owner's text about the menu links that have no section yet, and the note that the contact form is for practice
 * (it was in English). A text is updated only while it still holds the earlier seeder value; what the admin changed
 * is kept and listed.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new LessonUpdater)->apply(['arabic-attribute-word']);
    }

    /**
     * The new values are data: the earlier values are only kept as fingerprints, so this cannot be undone here.
     */
    public function down(): void {}
};
