<?php

namespace App\Services;

use App\Models\Stage;
use App\Models\StageBuild;
use App\Models\StageGuide;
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
        $before = $this->found($stage);
        DB::beginTransaction();

        try {
            $save();
            $after = $this->found($stage);
            $wanted = $this->names($this->build($stage));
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

        return array_filter($lost);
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
        return $stage->build ? StageBuild::query()->where('stage_id', $stage->build->id)->first() : null;
    }
}
