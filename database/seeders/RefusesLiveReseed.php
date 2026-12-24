<?php

namespace Database\Seeders;

use RuntimeException;

/**
 * Lesson seeders fill a fresh install only. On a database that already has the lessons, the database is the
 * single source of truth (the admin edits it), so running them again is refused: change lessons with a
 * migration that updates a row only while it still holds the old value (see 2026_12_24_211010_make_lesson_fixes_live).
 * ALLOW_LESSON_RESEED=true (config app.allow_lesson_reseed) lets them run anyway, e.g. on a throwaway copy.
 */
trait RefusesLiveReseed
{
    protected function refuseLiveReseed(bool $isAlreadySeeded): void
    {
        if ($isAlreadySeeded && ! config('app.allow_lesson_reseed')) {
            throw new RuntimeException(static::class.' refused: this database already has the lessons. Change them with a migration, not db:seed (or set ALLOW_LESSON_RESEED=true on a throwaway copy).');
        }
    }
}
