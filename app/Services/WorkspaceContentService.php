<?php

namespace App\Services;

use App\ActivityAction;
use App\Models\StageBuild;
use App\Models\User;
use App\Support\AddedTodos;
use App\Support\LessonUpdater;
use App\Support\WorkspaceSections;
use Database\Seeders\StageBuildSeeder;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

/**
 * Saves the "Workspace" part of the stage editor into stage_builds. Only texts and starter code can change: the check
 * rules always come from the stored row (or, on "Restore original", from the seeder), and a to-do the admin adds becomes
 * required only when the stage's sample solution still passes every check and the admin confirmed it. Learners' projects are never touched.
 * A column that did not change is not written, so App\Support\LessonUpdater still sees it as the seeder's.
 */
class WorkspaceContentService
{
    private const FILES = ['html' => 'index.html', 'css' => 'style.css', 'js' => 'script.js'];

    private const LOCALES = ['en', 'ar'];

    public function __construct(private ActivityLogService $activity, private StageBuildVerifier $verifier) {}

    /**
     * Call inside a transaction.
     *
     * @param  array{instructions?: array<string, array<int, string>>, checks?: array<string, array<int, array<string, string>>>, extras?: array<string, array<int, array<string, string>>>, starter?: array<string, string|null>, restore?: list<string>, added?: array<string, list<array<string, mixed>>>, confirmed?: string|null, is_trial?: bool}  $sent  is_trial: asked before the save, so nothing has to be confirmed yet
     *
     * @throws ValidationException when an added to-do cannot be required, or was not confirmed
     */
    public function save(StageBuild $build, array $sent, User $admin): bool
    {
        $build = StageBuild::query()->with('stage.template')->lockForUpdate()->findOrFail($build->id);
        $original = StageBuildSeeder::original($build->stage);
        $restore = $original === null ? [] : ($sent['restore'] ?? []);
        $values = $build->only(['instructions_en', 'instructions_ar', 'checks', 'extras', 'starter_html', 'starter_css', 'starter_js', 'added_todos']);
        $before = clone $build;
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

        $this->ensureLearnersCanFinish($before, $build);

        if (! ($sent['is_trial'] ?? false)) {
            $this->ensureConfirmed($before, $build, $sent['confirmed'] ?? null);
        }

        $build->save();

        $stage = $build->stage;
        $title = $stage->template ? "{$stage->title} ({$stage->template->name})" : $stage->title;
        $this->activity->log(ActivityAction::WorkspaceUpdated, $admin, $title.' · '.implode(', ', $changes));

        return true;
    }

    /**
     * At most five required and five guidance to-dos in a file, and with the examples of the required ones the stage's
     * sample solution passes every check, old and new. The whole stage is tried, not only the changed to-do: the example
     * of one may hold what another one checks. A save that changes no check is never refused for it.
     *
     * @throws ValidationException
     */
    private function ensureLearnersCanFinish(StageBuild $before, StageBuild $build): void
    {
        $rules = fn (StageBuild $build): string => LessonUpdater::fingerprint([
            array_map(fn (array $checks): array => array_map(fn (array $check): array => Arr::except($check, ['message_en', 'message_ar', 'missing_en', 'missing_ar']), $checks), $build->checks ?? []),
            array_map(fn (array $todos): array => array_map(fn (array $todo): array => Arr::except($todo, ['en', 'ar']), $todos), $build->added_todos ?? []),
        ]);

        if (blank($build->added_todos) || $rules($before) === $rules($build)) {
            return;
        }

        $errors = [];
        $required = [];

        foreach ($build->visibleTabs() as $file) {
            $originals = count($build->checks[$file] ?? []);
            $counts = ['required' => $originals, 'guidance' => 0];

            foreach (AddedTodos::of($build, $file) as $index => $todo) {
                $kind = $todo['required'] ? 'required' : 'guidance';
                $field = "workspace.added.{$file}.{$index}";

                if (++$counts[$kind] > ($todo['required'] ? AddedTodos::MAX_REQUIRED : AddedTodos::MAX_GUIDANCE)) {
                    $errors[$field] = __("admin.workspace.added.{$kind}_full", ['max' => AddedTodos::MAX_GUIDANCE]);
                } elseif ($todo['required']) {
                    // Its place among the checks: the originals come first
                    $required[$file][$counts['required'] - 1] = $field;
                }
            }
        }

        if ($errors === [] && $required !== []) {
            $errors = $this->failing($build, $required);
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * The required to-dos that fail with the sample solution and every example; all of them when an original check fails.
     *
     * @param  array<string, array<int, string>>  $required  file => place among its checks => field
     * @return array<string, string>
     */
    private function failing(StageBuild $build, array $required): array
    {
        $solution = AddedTodos::solution($build);
        $fields = array_merge(...array_values($required));
        $message = __('admin.workspace.added.unsafe');

        if ($solution === null || collect($required)->contains(fn (array $places, string $file): bool => count(AddedTodos::checks($build, $file)) !== count($places))) {
            return array_fill_keys($fields, $message);
        }

        $result = $this->verifier->verify($build->withAddedChecks(), ['html' => $solution['html_code'], 'css' => $solution['css_code'], 'js' => $solution['js_code']]);

        if ($result['all_passed']) {
            return [];
        }

        $failing = collect($required)
            ->flatMap(fn (array $places, string $file): array => array_filter($places, fn (int $place): bool => ! $result['tabs'][$file]['checks'][$place]['passed'], ARRAY_FILTER_USE_KEY))
            ->values()->all();

        return array_fill_keys($failing === [] ? $fields : $failing, $message);
    }

    /**
     * A to-do becomes required only for an admin who saw how many learners it reaches (StageCheckMatchService).
     *
     * @throws ValidationException
     */
    private function ensureConfirmed(StageBuild $before, StageBuild $build, ?string $confirmed): void
    {
        $new = AddedTodos::newlyRequired($before, $build);

        if ($new === [] || $confirmed === AddedTodos::confirmation($new)) {
            return;
        }

        $message = __('admin.workspace.added.learners_now', ['count' => $build->stage->learnersWorkingOnIt()]);
        $errors = [];

        foreach ($new as $file => $todos) {
            foreach (AddedTodos::of($build, $file) as $index => $todo) {
                if (in_array($todo['id'], array_column($todos, 'id'), true)) {
                    $errors["workspace.added.{$file}.{$index}"] = $message;
                }
            }
        }

        throw ValidationException::withMessages($errors);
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
                $values['added_todos'] = $this->withTodos($values['added_todos'], $file, []);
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

                if (isset($values['checks'][$file][$index]['missing_en'])) {
                    $fields[] = ["checks.{$file}.{$index}.missing_{$locale}", "checks.{$file}.{$index}.missing_{$locale}", $this->name($section).' to-do '.($index + 1)." missing links ({$locale})"];
                }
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

        if ($type === 'step' && $file !== null && isset($sent['added'][$file])) {
            $added = $this->withTodos($values['added_todos'], $file, $sent['added'][$file]);

            if (LessonUpdater::fingerprint($added) !== LessonUpdater::fingerprint($values['added_todos'])) {
                $values['added_todos'] = $added;
                $changed[] = $this->name($section).' added to-dos';
            }
        }

        return [$values, $changed];
    }

    /**
     * @param  array<string, list<array<string, mixed>>>|null  $all
     * @param  list<array<string, mixed>>  $todos
     * @return array<string, list<array<string, mixed>>>|null null when no file has one
     */
    private function withTodos(?array $all, string $file, array $todos): ?array
    {
        return array_filter([...($all ?? []), $file => $todos]) ?: null;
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
