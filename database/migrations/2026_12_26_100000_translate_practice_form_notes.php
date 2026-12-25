<?php

use App\Support\LessonUpdater;
use Illuminate\Database\Migrations\Migration;

/**
 * Makes the Arabic note that the form is for practice live in the landing sign-up guide (it was in English). The
 * contact guide's note is here too: it joined 2026_12_25_160000 after some copies may have run that migration. A text
 * is updated only while it still holds the English sentence; what the admin changed is kept and listed.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new LessonUpdater)->apply(['arabic-practice-form']);
    }

    /**
     * The new values are data: the earlier values are only kept as fingerprints, so this cannot be undone here.
     */
    public function down(): void {}
};
