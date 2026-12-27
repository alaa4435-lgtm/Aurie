<?php

namespace App\Support;

use App\Models\StageBuild;

/**
 * The parts of a stage's workspace (stage_builds) the admin edits one by one:
 *   html, css, js   a step: the file's instruction line and its to-do labels (checks.<file>[i].message_en / _ar),
 *                   and the to-dos the admin added (added_todos.<file>, App\Support\AddedTodos)
 *   line-3          an instruction line without a file (Stage 0: "Watch the preview…")
 *   extras-css      the optional "make it yours" steps of a file
 *   starter-css     the starter code of a file
 * Instruction line n belongs to file n, as in the learner's to-do list.
 */
final class WorkspaceSections
{
    /**
     * @return list<array{key: string, type: 'step'|'extras'|'starter', file: string|null, line: int|null}>
     */
    public static function of(StageBuild $build): array
    {
        $files = $build->visibleTabs();
        $lines = count($build->instructions_en ?? []);
        $sections = [];

        for ($index = 0; $index < max(count($files), $lines); $index++) {
            $file = $files[$index] ?? null;
            $sections[] = ['key' => $file ?? "line-{$index}", 'type' => 'step', 'file' => $file, 'line' => $index < $lines ? $index : null];
        }

        foreach ($files as $file) {
            if (($build->extras[$file] ?? []) !== []) {
                $sections[] = ['key' => "extras-{$file}", 'type' => 'extras', 'file' => $file, 'line' => null];
            }
        }

        foreach ($files as $file) {
            $sections[] = ['key' => "starter-{$file}", 'type' => 'starter', 'file' => $file, 'line' => null];
        }

        return $sections;
    }

    /**
     * What one section holds, to tell whether it still is the original.
     *
     * @param  array<string, mixed>  $values  the stage_builds columns
     * @param  array{key: string, type: string, file: string|null, line: int|null}  $section
     */
    public static function value(array $values, array $section): mixed
    {
        return match ($section['type']) {
            'extras' => $values['extras'][$section['file']] ?? [],
            'starter' => self::text($values['starter_'.$section['file']] ?? null),
            default => [
                $section['line'] === null ? null : [$values['instructions_en'][$section['line']] ?? null, $values['instructions_ar'][$section['line']] ?? null],
                $section['file'] === null ? [] : ($values['checks'][$section['file']] ?? []),
                $section['file'] === null ? [] : ($values['added_todos'][$section['file']] ?? []),
            ],
        };
    }

    /**
     * @param  array<string, mixed>|null  $original  null: the stage did not come from the seeder
     * @param  array{key: string, type: string, file: string|null, line: int|null}  $section
     */
    public static function isEdited(StageBuild $build, ?array $original, array $section): bool
    {
        return $original !== null && LessonUpdater::fingerprint(self::value($build->attributesToArray(), $section))
            !== LessonUpdater::fingerprint(self::value($original, $section));
    }

    /**
     * Text as it is stored: plain line endings ('' and null are the same).
     */
    public static function text(?string $text): string
    {
        return str_replace(["\r\n", "\r"], "\n", (string) $text);
    }
}
