<?php

namespace App\Support;

use App\Models\GuideLessonPreview;
use App\Models\GuideLessonStructure;
use App\Models\GuideTextOverride;
use App\Models\StageGuide;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * The texts of guide lessons the admin may edit, and their overrides (guide_text_overrides).
 *
 * The seeder owns the lessons: their order, code, steps and default text. A text is found by
 *   lesson key  the lesson's "key" (StageGuideSeeder::lesson(), e.g. "your-first-heading")
 *   block key   "lesson" (its own fields), "step-N" or "note-N" (N counts from 1, in the seeder's order),
 *               "added-..." for a step the admin added, "added-note-..." for a note (App\Support\GuideLessonSteps)
 *   field       title, intro, try, logic for "lesson"; text for a step or a note; title and text for an added note
 *   locale      en or ar
 * Only text a learner sees is listed: the notes ("explain") are shown only by lessons without steps.
 * Code and the order of the steps are in guide_lesson_structures, preview HTML in guide_lesson_previews;
 * "Your turn" goals (App\Support\GuideTryGoals) and solutions stay in code.
 */
final class GuideLessonTexts
{
    public const LOCALES = ['en', 'ar'];

    private const LESSON_FIELDS_BEFORE = ['title', 'intro'];

    private const LESSON_FIELDS_AFTER = ['try', 'logic'];

    /**
     * The editable blocks of a lesson in the order the guide shows them.
     *
     * @param  array<string, mixed>  $lesson
     * @return list<array{block: string, field: string, type: string, number: int|null}>
     */
    public static function blocks(array $lesson): array
    {
        $blocks = [];

        foreach (self::LESSON_FIELDS_BEFORE as $field) {
            if (self::has($lesson, 'lesson', $field)) {
                $blocks[] = ['block' => 'lesson', 'field' => $field, 'type' => $field, 'number' => null];
            }
        }

        $steps = $lesson['steps'] ?? [];
        $rows = $steps !== [] ? $steps : ($lesson['explain_en'] ?? []);
        $prefix = $steps !== [] ? 'step' : 'note';

        foreach (array_values($rows) as $index => $row) {
            $blocks[] = ['block' => $steps !== [] ? GuideLessonSteps::key($row, $index) : $prefix.'-'.($index + 1), 'field' => 'text', 'type' => $prefix, 'number' => $index + 1];
        }

        foreach (self::LESSON_FIELDS_AFTER as $field) {
            if (self::has($lesson, 'lesson', $field)) {
                $blocks[] = ['block' => 'lesson', 'field' => $field, 'type' => $field, 'number' => null];
            }
        }

        return $blocks;
    }

    /**
     * The lesson's own text of one block, field and language ('' when the lesson has none).
     *
     * @param  array<string, mixed>  $lesson
     */
    public static function read(array $lesson, string $block, string $field, string $locale): string
    {
        $value = match (true) {
            $block === 'lesson' => $lesson[$field.'_'.$locale] ?? null,
            str_starts_with($block, 'note-') => $lesson['explain_'.$locale][self::index($block)]['text'] ?? null,
            default => $lesson['steps'][self::stepIndex($lesson, $block)][$field.'_'.$locale] ?? null,
        };

        return is_string($value) ? $value : '';
    }

    /**
     * The lesson with one text replaced. A key the lesson does not have changes nothing.
     *
     * @param  array<string, mixed>  $lesson
     * @return array<string, mixed>
     */
    public static function write(array $lesson, string $block, string $field, string $locale, string $text): array
    {
        if (! self::has($lesson, $block, $field, $locale)) {
            return $lesson;
        }

        if ($block === 'lesson') {
            $lesson[$field.'_'.$locale] = $text;
        } elseif (str_starts_with($block, 'note-')) {
            $lesson['explain_'.$locale][self::index($block)]['text'] = $text;
        } else {
            $lesson['steps'][self::stepIndex($lesson, $block)][$field.'_'.$locale] = $text;
        }

        return $lesson;
    }

    /**
     * The lessons with the overrides of their stage in place. Without overrides they are returned unchanged.
     *
     * @param  list<array<string, mixed>>  $lessons
     * @param  iterable<GuideTextOverride>  $overrides
     * @return list<array<string, mixed>>
     */
    public static function apply(array $lessons, iterable $overrides): array
    {
        $byLesson = collect($overrides)->groupBy('lesson_key');

        foreach ($lessons as $index => $lesson) {
            foreach ($byLesson->get(self::key($lesson), []) as $override) {
                $lesson = self::write($lesson, $override->block_key, $override->field, $override->locale, $override->text);
            }

            $lessons[$index] = $lesson;
        }

        return $lessons;
    }

    /**
     * Shows the admin's steps, code and texts on the guide, in memory only: the guide row itself is never changed.
     */
    public static function applyTo(StageGuide $guide): StageGuide
    {
        if (! $guide->hasLessons()) {
            return $guide;
        }

        $structures = GuideLessonStructure::query()->where('stage_id', $guide->stage_id)->get();
        $overrides = GuideTextOverride::query()->where('stage_id', $guide->stage_id)->get();
        $previews = GuideLessonPreview::query()->where('stage_id', $guide->stage_id)->pluck('preview_html', 'lesson_key');

        if ($structures->isNotEmpty() || $overrides->isNotEmpty() || $previews->isNotEmpty()) {
            $lessons = self::apply(GuideLessonSteps::apply($guide->lessons, $structures), $overrides);
            $guide->lessons = array_map(
                fn (array $lesson): array => $previews->has(self::key($lesson)) ? [...$lesson, 'preview_html' => $previews->get(self::key($lesson))] : $lesson,
                $lessons,
            );
            $guide->syncOriginalAttribute('lessons');
        }

        // Last: the order, hidden and added lessons (an added lesson holds its own texts and steps)
        if (filled($guide->lesson_plan)) {
            $guide->lessons = GuideLessonPlan::apply($guide->lessons, $guide->lesson_plan);
            $guide->syncOriginalAttribute('lessons');
        }

        return $guide;
    }

    /**
     * Every editable text of a guide, keyed "lesson|block|field|locale", with the seeder's text.
     *
     * @return Collection<string, string>
     */
    public static function defaults(StageGuide $guide): Collection
    {
        $texts = collect();

        foreach ($guide->lessons ?? [] as $lesson) {
            foreach (self::blocks($lesson) as $block) {
                foreach (self::LOCALES as $locale) {
                    $texts->put(self::id(self::key($lesson), $block['block'], $block['field'], $locale), self::read($lesson, $block['block'], $block['field'], $locale));
                }
            }
        }

        return $texts;
    }

    /**
     * The lesson's key. Guides seeded before keys existed fall back to the slug of the English title,
     * which is what the seeder's keys were made from.
     *
     * @param  array<string, mixed>  $lesson
     */
    public static function key(array $lesson): string
    {
        return (string) ($lesson['key'] ?? Str::slug((string) ($lesson['title_en'] ?? '')));
    }

    public static function id(string $lessonKey, string $block, string $field, string $locale): string
    {
        return implode('|', [$lessonKey, $block, $field, $locale]);
    }

    /**
     * The same text, whichever line endings the browser sent.
     */
    public static function normalize(?string $text): string
    {
        return str_replace(["\r\n", "\r"], "\n", (string) $text);
    }

    /**
     * @param  array<string, mixed>  $lesson
     */
    private static function has(array $lesson, string $block, string $field, string $locale = 'en'): bool
    {
        return match (true) {
            $block === 'lesson' => in_array($field, [...self::LESSON_FIELDS_BEFORE, ...self::LESSON_FIELDS_AFTER], true) && array_key_exists($field.'_'.$locale, $lesson),
            str_starts_with($block, 'note-') => $field === 'text' && ($lesson['steps'] ?? []) === [] && isset($lesson['explain_'.$locale][self::index($block)]),
            default => in_array($field, GuideLessonSteps::isNote($block) ? ['title', 'text'] : ['text'], true) && self::stepIndex($lesson, $block) !== null,
        };
    }

    /**
     * Where the step with this key is now; the admin may have moved or deleted it.
     *
     * @param  array<string, mixed>  $lesson
     */
    private static function stepIndex(array $lesson, string $block): ?int
    {
        foreach (array_values($lesson['steps'] ?? []) as $index => $step) {
            if (GuideLessonSteps::key($step, $index) === $block) {
                return $index;
            }
        }

        return null;
    }

    private static function index(string $block): int
    {
        return (int) substr($block, strpos($block, '-') + 1) - 1;
    }
}
