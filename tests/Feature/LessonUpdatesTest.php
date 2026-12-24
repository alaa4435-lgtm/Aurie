<?php

use App\Models\Stage;
use App\Models\StageBuild;
use App\Models\StageGuide;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;

/**
 * Lessons live in the database (the admin edits them): changes go live through a migration that updates a value only
 * while it still holds an earlier seeder value, and the seeders refuse to run again.
 */
beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
});

function lessonUpdates(): object
{
    return require database_path('migrations/2026_12_24_211010_make_lesson_fixes_live.php');
}

it('does nothing on a fresh install: the seeders already wrote the new values', function () {
    $before = [StageGuide::all()->toArray(), StageBuild::all()->toArray()];

    ob_start();
    lessonUpdates()->up();

    expect(ob_get_clean())->toBe('')
        ->and([StageGuide::all()->toArray(), StageBuild::all()->toArray()])->toBe($before);
});

// ───────────────────────── The seeders ─────────────────────────

it('refuses to seed the lessons again on a database that has them', function (string $seeder) {
    $before = [Stage::all()->toArray(), StageGuide::all()->toArray(), StageBuild::all()->toArray()];

    expect(fn () => $this->seed($seeder))->toThrow(RuntimeException::class, 'Change them with a migration, not db:seed');
    expect([Stage::all()->toArray(), StageGuide::all()->toArray(), StageBuild::all()->toArray()])->toBe($before);
})->with([StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);

it('seeds again only when ALLOW_LESSON_RESEED is set, e.g. on a throwaway copy', function () {
    config(['app.allow_lesson_reseed' => true]);

    $this->seed([StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);

    expect(StageGuide::count())->toBe(12);
});
