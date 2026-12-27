<?php

namespace App\Support;

use App\Models\Stage;
use Illuminate\Support\Facades\DB;

/**
 * A fingerprint of everything the stage editor saves: the guide, its lesson texts, steps and previews, the workspace of
 * the paired build step, the resources, and the name of the stage. The page carries the one it was opened with; when it differs at the save,
 * someone else saved in between. Two saves in the same second differ too, which a last-updated time would miss.
 */
final class StageEditorVersion
{
    private const TABLES = ['stage_guides', 'guide_text_overrides', 'guide_lesson_structures', 'guide_lesson_previews', 'stage_resources'];

    public static function of(Stage $stage): string
    {
        $rows = array_map(fn (string $table): array => self::rows($table, $stage->id), self::TABLES);
        $rows[] = $stage->build ? self::rows('stage_builds', $stage->build->id) : [];

        // A name shared by two projects may be changed from the other project's editor
        $rows[] = StageNames::saved($stage->partSlug());

        return sha1(serialize($rows));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function rows(string $table, int $stageId): array
    {
        return DB::table($table)->where('stage_id', $stageId)->orderBy('id')->get()
            ->map(fn (object $row): array => array_diff_key((array) $row, ['created_at' => true, 'updated_at' => true, 'updated_by' => true]))
            ->all();
    }
}
