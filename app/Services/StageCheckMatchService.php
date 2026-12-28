<?php

namespace App\Services;

use App\Models\Stage;
use App\Models\StageBuild;
use App\Models\StageGuide;
use App\Support\AddedTodos;
use App\Support\GuideLessonTexts;
use App\Support\WorkspaceChecks;
use Illuminate\Support\Facades\DB;

/**
 * Tells the admin, before a save, which names the workspace checks look for (.logo, <nav>, href="#about") would disappear
 * from the stage's lesson code, instructions or starter code (names only: a removed CSS property is not noticed). Only names that are there now count: what never held a
 * name gives no warning. It is a warning only; saving is never refused for it.
 */
class StageCheckMatchService
{
    private const FILES = ['html', 'css', 'js'];

    /**
     * Tries the save and undoes it, so the answer is about exactly what the real save would write.
     *
     * @param  callable(): mixed  $save
     * @return array<string, list<string>> place (lessons, instructions_en, instructions_ar, starter) => the names it loses
     */
    public function lostBy(Stage $stage, callable $save): array
    {
        return $this->review($stage, $save)['lost'];
    }

    /**
     * What the admin is asked before the save: the names it loses, and the to-dos it makes required (null when none).
     *
     * @param  callable(): mixed  $save
     * @return array{lost: array<string, list<string>>, required: array{confirmation: string, learners: int, todos: list<array{text: string, names: list<string>}>}|null}
     */
    public function review(Stage $stage, callable $save): array
    {
        $before = $this->found($stage);
        $buildBefore = $this->build($stage);
        DB::beginTransaction();

        try {
            $save();
            $after = $this->found($stage);
            $build = $this->build($stage);
            $wanted = $this->names($build);
            // Before the undo: a lesson added or hidden in the same save counts
            $required = $build === null ? null : $this->newlyRequired($stage, $buildBefore, $build);
        } finally {
            DB::rollBack();
        }

        $lost = [];

        foreach ($before as $place => $files) {
            foreach ($files as $file => $names) {
                // A name the checks no longer look for ("Restore original" brings its own checks back) is no loss
                $gone = array_intersect(array_diff($names, $after[$place][$file] ?? []), $wanted[$file] ?? []);
                $lost[$place] = array_values(array_unique([...($lost[$place] ?? []), ...$gone]));
            }
        }

        return ['lost' => array_filter($lost), 'required' => $required];
    }

    /**
     * @return array{confirmation: string, learners: int, todos: list<array{text: string, names: list<string>}>}|null
     */
    private function newlyRequired(Stage $stage, ?StageBuild $before, StageBuild $after): ?array
    {
        $new = AddedTodos::newlyRequired($before, $after);

        if ($new === []) {
            return null;
        }

        $guide = StageGuide::query()->where('stage_id', $stage->id)->first();
        $lessons = collect($guide?->hasLessons() ? GuideLessonTexts::applyTo($guide)->lessons : [])
            ->map(fn (array $lesson): array => ['file' => $this->fileOf($lesson), 'code' => (string) ($lesson['manual_code'] ?? $lesson['code'] ?? '')]);
        $todos = [];

        foreach ($new as $file => $list) {
            // A CSS rule may use a name the HTML lessons teach; a tag or class of index.html has to be in an HTML lesson
            $code = $lessons->when($file === 'html', fn ($lessons) => $lessons->where('file', 'html'))->implode('code', "\n");
            $css = $lessons->where('file', 'css')->implode('code', "\n");

            foreach ($list as $todo) {
                $check = AddedTodos::check($todo);
                $names = array_filter(WorkspaceChecks::names([$check]), fn (string $name): bool => ! WorkspaceChecks::isInCode($name, $code, $file === 'html' ? 'html' : 'all'));
                $properties = (array) ($check['property'] ?? []);

                if ($properties !== [] && preg_match('/(?<![\w-])(?:'.implode('|', array_map(preg_quote(...), $properties)).')\s*:/i', $css) !== 1) {
                    $names[] = $properties[0];
                }

                $todos[] = ['text' => $todo[app()->getLocale() === 'ar' ? 'ar' : 'en'], 'names' => array_values($names)];
            }
        }

        return ['confirmation' => AddedTodos::confirmation($new), 'learners' => $stage->learnersWorkingOnIt(), 'todos' => $todos];
    }

    /**
     * The wanted names each place holds now, once for the whole stage ("all") and once per file: class="logo" gone from
     * the HTML lesson is a loss although the CSS lesson still says .logo.
     *
     * @return array<string, array<string, list<string>>> place => file or "all" => names
     */
    private function found(Stage $stage): array
    {
        $build = $this->build($stage);
        $guide = StageGuide::query()->where('stage_id', $stage->id)->first();
        $lessons = collect($guide?->hasLessons() ? GuideLessonTexts::applyTo($guide)->lessons : []);
        $text = fn (iterable $parts): string => collect($parts)->filter(fn (mixed $part): bool => is_string($part))->implode("\n");
        $found = ['lessons' => [], 'instructions_en' => [], 'instructions_ar' => [], 'starter' => []];

        foreach ($this->names($build) as $file => $names) {
            $files = $file === 'all' ? self::FILES : [$file];
            // The code the learner copies: "The full code" written by hand, else the one built from the steps
            $code = $text($lessons->filter(fn (array $lesson): bool => in_array($this->fileOf($lesson), $files, true))
                ->map(fn (array $lesson): mixed => $lesson['manual_code'] ?? $lesson['code'] ?? null));
            $starter = $text(array_map(fn (string $name): mixed => $build->{'starter_'.$name}, $files));

            $found['lessons'][$file] = array_values(array_filter($names, fn (string $name): bool => WorkspaceChecks::isInCode($name, $code, $file)));
            $found['starter'][$file] = array_values(array_filter($names, fn (string $name): bool => WorkspaceChecks::isInCode($name, $starter, $file)));

            foreach (GuideLessonTexts::LOCALES as $locale) {
                $lines = $build->{'instructions_'.$locale} ?? [];
                $line = array_search($file, $build->visibleTabs(), true);
                $instructions = $text([
                    ...($file === 'all' ? $lines : [$lines[$line] ?? null]),
                    ...collect($build->checks)->only($files)->flatten(1)->pluck('message_'.$locale),
                ]);
                $found['instructions_'.$locale][$file] = array_values(array_filter($names, fn (string $name): bool => WorkspaceChecks::isInText($name, $instructions)));
            }
        }

        return $found;
    }

    /**
     * @return array<string, list<string>> file => the names its checks look for; "all" => every one of them
     */
    private function names(?StageBuild $build): array
    {
        if ($build === null) {
            return [];
        }

        $names = array_map(WorkspaceChecks::names(...), array_intersect_key($build->checks ?? [], array_flip(self::FILES)));

        return ['all' => array_values(array_unique(array_merge(...array_values($names)))), ...$names];
    }

    /**
     * @param  array<string, mixed>  $lesson
     */
    private function fileOf(array $lesson): string
    {
        return ['css' => 'css', 'javascript' => 'js'][$lesson['language'] ?? 'html'] ?? 'html';
    }

    private function build(Stage $stage): ?StageBuild
    {
        return $stage->build ? StageBuild::query()->where('stage_id', $stage->build->id)->first()?->withAddedChecks() : null;
    }
}
