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
 * from the stage's lesson code, instructions or starter code. Only names that are there now count: what never held a
 * name gives no warning. It is a warning only; saving is never refused for it.
 */
class StageCheckMatchService
{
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

        foreach ($before as $place => $names) {
            // A name the checks no longer look for ("Restore original" brings its own checks back) is no loss
            $lost[$place] = array_values(array_intersect(array_diff($names, $after[$place]), $wanted));
        }

        return array_filter($lost);
    }

    /**
     * @return array<string, list<string>> place => the wanted names it holds now
     */
    private function found(Stage $stage): array
    {
        $build = $this->build($stage);
        $guide = StageGuide::query()->where('stage_id', $stage->id)->first();
        $lessons = $guide?->hasLessons() ? GuideLessonTexts::applyTo($guide)->lessons : [];
        $names = $this->names($build);
        $labels = fn (string $locale): array => collect($build?->checks ?? [])->flatten(1)->pluck('message_'.$locale)->all();
        $text = fn (array $parts): string => implode("\n", array_filter($parts, is_string(...)));

        // The code the learner copies: "The full code" written by hand, else the one built from the steps
        $code = $text(array_map(fn (array $lesson): mixed => $lesson['manual_code'] ?? $lesson['code'] ?? null, $lessons));
        $starter = $text([$build?->starter_html, $build?->starter_css, $build?->starter_js]);
        $instructions = [
            'en' => $text([...($build?->instructions_en ?? []), ...$labels('en')]),
            'ar' => $text([...($build?->instructions_ar ?? []), ...$labels('ar')]),
        ];

        return [
            'lessons' => array_values(array_filter($names, fn (string $name): bool => WorkspaceChecks::isInCode($name, $code))),
            'instructions_en' => array_values(array_filter($names, fn (string $name): bool => WorkspaceChecks::isInText($name, $instructions['en']))),
            'instructions_ar' => array_values(array_filter($names, fn (string $name): bool => WorkspaceChecks::isInText($name, $instructions['ar']))),
            'starter' => array_values(array_filter($names, fn (string $name): bool => WorkspaceChecks::isInCode($name, $starter))),
        ];
    }

    /**
     * @return list<string>
     */
    private function names(?StageBuild $build): array
    {
        return array_values(array_unique(array_merge(...array_map(WorkspaceChecks::names(...), array_values($build?->checks ?? [])))));
    }

    private function build(Stage $stage): ?StageBuild
    {
        return $stage->build ? StageBuild::query()->where('stage_id', $stage->build->id)->first() : null;
    }
}
