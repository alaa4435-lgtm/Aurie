<?php

use App\Support\LessonUpdater;
use Illuminate\Database\Migrations\Migration;

/**
 * Makes two Arabic guide texts live: an HTML attribute is "سمة" (never "خاصية", which is a CSS property), and the
 * owner's text about the menu links that have no section yet. A text is updated only
 * while it still holds the earlier seeder value; what the admin changed is kept and listed.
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
