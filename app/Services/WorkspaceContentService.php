<?php

namespace App\Services;

use App\ActivityAction;
use App\Models\StageBuild;
use App\Models\User;
use App\Support\LessonUpdater;
use App\Support\WorkspaceSections;
use Database\Seeders\StageBuildSeeder;

/**
 * Saves the "Workspace" part of the stage editor into stage_builds. Only texts and starter code can change: the check
 * rules always come from the stored row (or, on "Restore original", from the seeder). Learners' projects are never touched.
 * A column that did not change is not written, so App\Support\LessonUpdater still sees it as the seeder's.
 */
class WorkspaceContentService
{
    private const FILES = ['html' => 'index.html', 'css' => 'style.css', 'js' => 'script.js'];

    private const LOCALES = ['en', 'ar'];

    public function __construct(private ActivityLogService $activity) {}

    /**
     * Call inside a transaction.
     *
     * @param  array{instructions?: array<string, array<int, string>>, checks?: array<string, array<int, array<string, string>>>, extras?: array<string, array<int, array<string, string>>>, starter?: array<string, string|null>, restore?: list<string>}  $sent
     */
    public function save(StageBuild $build, array $sent, User $admin): bool
    {
        $build = StageBuild::query()->with('stage.template')->lockForUpdate()->findOrFail($build->id);
        $original = StageBuildSeeder::original($build->stage);
        $restore = $original === null ? [] : ($sent['restore'] ?? []);
        $values = $build->only(['instructions_en', 'instructions_ar', 'checks', 'extras', 'starter_html', 'starter_css', 'starter_js']);
        $changes = [];

        foreach (WorkspaceSections::of($build) as $section) {
            if (in_array($section['key'], $restore, true)) {
                if (WorkspaceSections::isEdited($build, $original, $section)) {
                    $values = $this->restored($values, $original, $section);
                    $changes[] = $this->name($section).' (original restored)';
                }

                continue;
            }

            [$values, $changed] = $this->edited($values, $sent, $section);
            array_push($changes, ...$changed);
        }

        if ($changes === []) {
            return false;
        }

        foreach ($values as $column => $value) {
            if (LessonUpdater::fingerprint($value) !== LessonUpdater::fingerprint($build->{$column})) {
                $build->{$column} = $value;
            }
        }

        $build->save();

        $stage = $build->stage;
        $title = $stage->template ? "{$stage->title} ({$stage->template->name})" : $stage->title;
        $this->activity->log(ActivityAction::WorkspaceUpdated, $admin, $title.' · '.implode(', ', $changes));

        return true;
    }

    /**
     * Puts the seeder's own value back: for a file its whole list of checks, the rules too, so labels and rules match again.
     *
     * @param  array<string, mixed>  $values
     * @param  array<string, mixed>  $original
     * @param  array{type: string, file: string|null, line: int|null}  $section
     * @return array<string, mixed>
     */
    private function restored(array $values, array $original, array $section): array
    {
        $file = $section['file'];

        if ($section['type'] === 'starter') {
            $values['starter_'.$file] = $original['starter_'.$file];
        } elseif ($section['type'] === 'extras') {
            $values['extras'][$file] = $original['extras'][$file] ?? [];
            $values['extras'] = array_filter($values['extras']) ?: null;
        } else {
            foreach (self::LOCALES as $locale) {
                if ($section['line'] !== null && isset($original['instructions_'.$locale][$section['line']])) {
                    $values['instructions_'.$locale][$section['line']] = $original['instructions_'.$locale][$section['line']];
                }
            }

            if ($file !== null) {
                $values['checks'][$file] = $original['checks'][$file] ?? [];
            }
        }

        return $values;
    }

    /**
     * Lays the sent texts over the stored ones; a text the row does not have is ignored.
     *
     * @param  array<string, mixed>  $values
     * @param  array<string, mixed>  $sent
     * @param  array{key: string, type: string, file: string|null, line: int|null}  $section
     * @return array{0: array<string, mixed>, 1: list<string>} the new values, and the names of the changed fields
     */
    private function edited(array $values, array $sent, array $section): array
    {
        ['type' => $type, 'file' => $file, 'line' => $line] = $section;
        $fields = [];

        if ($type === 'starter') {
            $fields[] = ['starter_'.$file, "starter.{$file}", $this->name($section)];
        }

        foreach (self::LOCALES as $locale) {
            if ($type === 'step' && $line !== null) {
                $fields[] = ["instructions_{$locale}.{$line}", "instructions.{$locale}.{$line}", $this->name($section)." instruction ({$locale})"];
            }

            foreach (array_keys($type === 'step' && $file !== null ? ($values['checks'][$file] ?? []) : []) as $index) {
                $fields[] = ["checks.{$file}.{$index}.message_{$locale}", "checks.{$file}.{$index}.{$locale}", $this->name($section).' to-do '.($index + 1)." ({$locale})"];
            }

            foreach (array_keys($type === 'extras' ? $values['extras'][$file] : []) as $index) {
                $fields[] = ["extras.{$file}.{$index}.{$locale}", "extras.{$file}.{$index}.{$locale}", $this->name($section).' '.($index + 1)." ({$locale})"];
            }
        }

        $changed = [];

        foreach ($fields as [$stored, $name, $label]) {
            // The starter of a file may be emptied, a text may not (the request refuses that first)
            if (! data_get($sent, $name) && ! ($type === 'starter' && array_key_exists($file, $sent['starter'] ?? []))) {
                continue;
            }

            $text = WorkspaceSections::text(data_get($sent, $name));
            $current = WorkspaceSections::text(data_get($values, $stored));

            if ($type === 'starter' ? $text !== $current : trim($text) !== trim($current)) {
                data_set($values, $stored, $text);
                $changed[] = $label;
            }
        }

        return [$values, $changed];
    }

    /**
     * How the activity log names a section.
     *
     * @param  array{type: string, file: string|null, line: int|null}  $section
     */
    private function name(array $section): string
    {
        $file = self::FILES[$section['file']] ?? 'step '.($section['line'] + 1);

        return match ($section['type']) {
            'extras' => "optional step {$file}",
            'starter' => "starter {$file}",
            default => $file,
        };
    }
}
