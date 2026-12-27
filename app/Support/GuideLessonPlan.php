<?php

namespace App\Support;

use App\Models\StageGuide;

/**
 * Which lessons a guide shows and in which order, as the admin arranged them (stage_guides.lesson_plan).
 * The seeder's lessons in stage_guides.lessons are never changed; an empty plan shows them as they are.
 *
 *   order        lesson keys as learners see them (left out while it is the seeder's order)
 *   hidden       the seeder's lessons learners do not see
 *   no_try       lessons without "Your turn"
 *   added        the admin's own lessons, whole, each with its number
 *   last_number  the last number given to an added lesson; it survives "Restore original", so none is used twice
 *
 * A learner's tries are saved by lesson number: a seeder lesson keeps its place in the seeder's list, an added lesson
 * gets a number from 1000. Moving or hiding lessons therefore never puts a tick on another lesson.
 */
final class GuideLessonPlan
{
    public const FIRST_NUMBER = 1000;

    public const MIN_LESSONS = 1;

    public const MAX_LESSONS = 12;

    public const LANGUAGES = ['html', 'css', 'javascript'];

    private const KEY_PATTERN = '/^added-lesson-[a-z0-9]{1,20}$/';

    /**
     * The lessons learners see, in order, each with its "number". Lessons that have one already are returned as they are.
     *
     * @param  list<array<string, mixed>>  $lessons  the seeder's
     * @param  array<string, mixed>|null  $plan
     * @return list<array<string, mixed>>
     */
    public static function apply(array $lessons, ?array $plan): array
    {
        if (blank($plan) || isset($lessons[0]['number'])) {
            return $lessons;
        }

        $state = self::state($lessons, $plan);
        $known = self::known($lessons, $plan);

        return array_map(function (string $key) use ($known, $state): array {
            return in_array($key, $state['no_try'], true) ? self::withoutTry($known[$key]) : $known[$key];
        }, $state['order']);
    }

    /**
     * The number a learner's try of this lesson is saved under.
     *
     * @param  array<string, mixed>  $lesson
     */
    public static function number(array $lesson, int $index): int
    {
        return $lesson['number'] ?? $index;
    }

    /**
     * Whether the "Your turn" of this lesson counts: it has a live result, and is not optional or taken out.
     *
     * @param  array<string, mixed>  $lesson
     */
    public static function countsTry(array $lesson): bool
    {
        return ($lesson['preview'] ?? true) && ! ($lesson['optional'] ?? false) && ! ($lesson['no_try'] ?? false);
    }

    /**
     * Changes with the lessons and their order, so a learner's saved place is not used on another list; '' = the seeder's list.
     */
    public static function signature(StageGuide $guide): string
    {
        $plan = $guide->lesson_plan ?? [];

        if (blank($plan['order'] ?? null) && blank($plan['hidden'] ?? null)) {
            return '';
        }

        return substr(sha1(implode('|', array_map(GuideLessonTexts::key(...), self::apply($guide->lessons ?? [], $plan)))), 0, 8);
    }

    /**
     * The plan as the editor shows and sends it: every visible lesson, the hidden ones, those without "Your turn", and
     * the added ones with their code language. Lessons the plan does not know yet (a later update) are visible;
     * lessons that are gone are left out; optional lessons stay last.
     *
     * @param  list<array<string, mixed>>  $lessons  the seeder's
     * @param  array<string, mixed>|null  $plan
     * @return array{order: list<string>, hidden: list<string>, no_try: list<string>, added: list<array{key: string, language: string}>}
     */
    public static function state(array $lessons, ?array $plan): array
    {
        $originals = array_map(GuideLessonTexts::key(...), $lessons);
        $optional = array_map(GuideLessonTexts::key(...), array_filter($lessons, fn (array $lesson): bool => (bool) ($lesson['optional'] ?? false)));
        $added = array_map(fn (array $lesson): array => ['key' => $lesson['key'], 'language' => $lesson['language']], array_values($plan['added'] ?? []));
        $all = [...$originals, ...array_column($added, 'key')];

        $hidden = array_values(array_intersect($originals, $plan['hidden'] ?? []));
        $order = array_values(array_intersect($plan['order'] ?? [], array_diff($all, $hidden)));
        $order = [...$order, ...array_values(array_diff($all, $hidden, $order))];

        return [
            'order' => [...array_values(array_diff($order, $optional)), ...array_values(array_intersect($order, $optional))],
            'hidden' => $hidden,
            'no_try' => array_values(array_intersect($all, $plan['no_try'] ?? [])),
            'added' => $added,
        ];
    }

    /**
     * The same text as JSON.stringify in public/js/admin/lesson-plan.js, so an untouched plan compares as equal.
     *
     * @param  array<string, mixed>  $state
     */
    public static function encode(array $state): string
    {
        return json_encode($state, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /**
     * A plan from the editor, or null when it is not one this guide can have. The number of lessons and the code
     * languages are not looked at: the form names those errors.
     *
     * @param  list<array<string, mixed>>  $lessons  the seeder's
     * @return array{order: list<string>, hidden: list<string>, no_try: list<string>, added: list<array{key: string, language: string}>}|null
     */
    public static function decode(string $json, array $lessons): ?array
    {
        $data = json_decode($json, true);

        foreach (['order', 'hidden', 'no_try', 'added'] as $list) {
            if (! is_array($data[$list] ?? null) || ! array_is_list($data[$list]) || count($data[$list]) > 100) {
                return null;
            }
        }

        foreach ($data['added'] as $lesson) {
            if (! is_array($lesson) || ! is_string($lesson['key'] ?? null) || ! is_string($lesson['language'] ?? null) || preg_match(self::KEY_PATTERN, $lesson['key']) !== 1) {
                return null;
            }
        }

        $keys = [...$data['order'], ...$data['hidden'], ...$data['no_try']];

        if (array_filter($keys, is_string(...)) !== $keys || array_unique(array_column($data['added'], 'key')) !== array_column($data['added'], 'key')) {
            return null;
        }

        return self::state($lessons, $data);
    }

    /**
     * What is stored for a plan of the editor: only what differs from the seeder's list. Null = nothing does.
     *
     * @param  list<array<string, mixed>>  $lessons  the seeder's
     * @param  array{order: list<string>, hidden: list<string>, no_try: list<string>, added: list<array{key: string, language: string}>}  $state
     * @param  array<string, array<string, mixed>>  $added  lesson key => the whole added lesson
     * @param  array<string, mixed>|null  $saved  the plan stored now: its lessons keep their numbers
     * @return array<string, mixed>|null
     */
    public static function store(array $lessons, array $state, array $added, ?array $saved): ?array
    {
        $numbers = array_column($saved['added'] ?? [], 'number', 'key');
        $last = $saved['last_number'] ?? self::FIRST_NUMBER - 1;
        $plan = [];

        foreach ($state['added'] as ['key' => $key]) {
            $plan['added'][] = [...$added[$key], 'number' => $numbers[$key] ?? ++$last];
        }

        if ($state['order'] !== self::state($lessons, null)['order']) {
            $plan['order'] = $state['order'];
        }

        foreach (['hidden', 'no_try'] as $list) {
            if ($state[$list] !== []) {
                $plan[$list] = $state[$list];
            }
        }

        if ($last >= self::FIRST_NUMBER) {
            $plan['last_number'] = $last;
        }

        return $plan === [] ? null : $plan;
    }

    /**
     * An added lesson without any text or code yet.
     *
     * @return array<string, mixed>
     */
    public static function blank(string $key, string $language): array
    {
        return [
            'key' => $key,
            'title_en' => '', 'title_ar' => '',
            'intro_en' => '', 'intro_ar' => '',
            'language' => $language,
            'code' => '',
            'preview' => true,
            'preview_html' => '',
            'steps' => [],
            'try_en' => '', 'try_ar' => '',
            'logic_en' => '', 'logic_ar' => '',
        ];
    }

    /**
     * An added lesson from what the editor sent.
     *
     * @param  array{steps: list<string>, lines: list<array{0: string, 1: string}>}  $structure
     * @param  array<string, array<string, array<string, string>>>  $texts  block => field => locale => text
     * @return array<string, mixed>
     */
    public static function lesson(string $key, string $language, array $structure, array $texts, ?string $manualCode, string $previewHtml): array
    {
        $text = fn (string $block, string $field, string $locale): string => GuideLessonTexts::normalize($texts[$block][$field][$locale] ?? '');
        $details = [];

        foreach ($structure['steps'] as $step) {
            $details[$step] = [
                'text_en' => $text($step, 'text', 'en'),
                'text_ar' => $text($step, 'text', 'ar'),
                'title_en' => $text($step, 'title', 'en'),
                'title_ar' => $text($step, 'title', 'ar'),
                'mark' => GuideLessonSteps::markFor($step, $structure, $language),
            ];
        }

        $lesson = GuideLessonSteps::build(self::blank($key, $language), $structure, $details);

        foreach (['title', 'intro', 'try', 'logic'] as $field) {
            foreach (GuideLessonTexts::LOCALES as $locale) {
                $lesson[$field.'_'.$locale] = $text('lesson', $field, $locale);
            }
        }

        // An HTML lesson is its own page
        $lesson['preview_html'] = $language === 'html' ? '' : GuideLessonTexts::normalize($previewHtml);

        return $manualCode === null ? $lesson : [...$lesson, 'manual_code' => $manualCode];
    }

    public static function isAdded(string $key): bool
    {
        return str_starts_with($key, 'added-lesson-');
    }

    /**
     * Every lesson by key, the seeder's with their place as number.
     *
     * @param  list<array<string, mixed>>  $lessons
     * @param  array<string, mixed>  $plan
     * @return array<string, array<string, mixed>>
     */
    private static function known(array $lessons, array $plan): array
    {
        $known = [];

        foreach ($lessons as $index => $lesson) {
            $known[GuideLessonTexts::key($lesson)] = [...$lesson, 'number' => $index];
        }

        foreach ($plan['added'] ?? [] as $lesson) {
            $known[$lesson['key']] = $lesson;
        }

        return $known;
    }

    /**
     * @param  array<string, mixed>  $lesson
     * @return array<string, mixed>
     */
    private static function withoutTry(array $lesson): array
    {
        return [...$lesson, 'no_try' => true, 'try_en' => '', 'try_ar' => '', 'logic_en' => '', 'logic_ar' => ''];
    }
}
