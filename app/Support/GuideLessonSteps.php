<?php

namespace App\Support;

use App\Models\GuideLessonStructure;

/**
 * The code and the steps of a guide lesson as the admin may change them (guide_lesson_structures).
 *
 * A structure is {steps: [step key, ...], lines: [[step key, line of code], ...]}: the steps in teaching order,
 * and every line of the lesson's code, in code order, with the one step that adds it.
 * The seeder's steps are "step-N" (N counts from 1, in the seeder's order) wherever they are moved, so their
 * text edits (guide_text_overrides) stay with them; the admin's own steps are "added-...", and the admin's notes
 * "added-note-...": a screen with a title and a text, which adds no code (no line belongs to a note).
 */
final class GuideLessonSteps
{
    /** Sent instead of a structure: back to the seeder's steps. */
    public const ORIGINAL = 'original';

    public const MAX_STEPS = 20;

    public const MAX_LINES = 200;

    public const MAX_LINE_LENGTH = 500;

    public const MAX_TITLE_LENGTH = 200;

    public const MAX_MANUAL_CODE_LENGTH = 50000;

    /**
     * The key of the step at $index.
     *
     * @param  array<string, mixed>  $step
     */
    public static function key(array $step, int $index): string
    {
        return $step['key'] ?? 'step-'.($index + 1);
    }

    public static function isAdded(string $key): bool
    {
        return str_starts_with($key, 'added-');
    }

    public static function isNote(string $key): bool
    {
        return str_starts_with($key, 'added-note-');
    }

    /**
     * The structure of a lesson as it is now.
     *
     * @param  array<string, mixed>  $lesson
     * @return array{steps: list<string>, lines: list<array{0: string, 1: string}>}
     */
    public static function structure(array $lesson): array
    {
        $keys = [];
        $owners = [];

        foreach (array_values($lesson['steps'] ?? []) as $index => $step) {
            $keys[] = $key = self::key($step, $index);

            foreach ($step['lines'] as $line) {
                $owners[$line] = $key;
            }
        }

        $lines = [];

        foreach (preg_split('/\R/u', (string) ($lesson['code'] ?? '')) as $index => $text) {
            $lines[] = [$owners[$index + 1] ?? $keys[0] ?? '', $text];
        }

        return ['steps' => $keys, 'lines' => $lines];
    }

    /**
     * The full code of a structure: its lines in order, without spaces at their ends.
     * public/js/admin/full-code.js (assemble) builds the same text in the editor.
     *
     * @param  array{steps: list<string>, lines: list<array{0: string, 1: string}>}  $structure
     */
    public static function assemble(array $structure): string
    {
        return implode("\n", array_map(fn (array $line): string => rtrim($line[1]), $structure['lines']));
    }

    /**
     * The same code, whichever line endings the browser sent; null when it is empty (built from the steps).
     */
    public static function manualCode(?string $code): ?string
    {
        $code = str_replace(["\r\n", "\r"], "\n", (string) $code);

        return trim($code) === '' ? null : $code;
    }

    /**
     * @param  array{steps: list<string>, lines: list<array{0: string, 1: string}>}  $structure
     */
    public static function encode(array $structure): string
    {
        // The same text as JSON.stringify in public/js/admin/lesson-steps.js, so an untouched lesson compares as equal
        return json_encode($structure, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_LINE_TERMINATORS | JSON_THROW_ON_ERROR);
    }

    /**
     * A structure from the editor, or null when it is not one this lesson can have.
     * A step without code is let through: the form names that step (stepsWithoutCode).
     *
     * @param  array<string, mixed>  $lesson  as the seeder wrote it
     * @param  list<string>  $savedKeys  steps of the saved structure, which may be gone from the seeder
     * @return array{steps: list<string>, lines: list<array{0: string, 1: string}>}|null
     */
    public static function decode(string $json, array $lesson, array $savedKeys = []): ?array
    {
        $data = json_decode($json, true);
        $steps = $data['steps'] ?? null;
        $lines = $data['lines'] ?? null;

        if (! is_array($steps) || ! is_array($lines) || ! array_is_list($steps) || ! array_is_list($lines)
            || $steps === [] || count($steps) > self::MAX_STEPS || count($lines) > self::MAX_LINES) {
            return null;
        }

        $known = [...self::structure($lesson)['steps'], ...$savedKeys];

        foreach ($steps as $key) {
            if (! is_string($key) || ! (in_array($key, $known, true) || preg_match('/^added-(note-)?[a-z0-9]{1,20}$/', $key) === 1)) {
                return null;
            }
        }

        // Notes only would leave the lesson without code
        if (array_unique($steps) !== $steps || array_filter($steps, fn (string $key): bool => ! self::isNote($key)) === []) {
            return null;
        }

        $clean = [];

        foreach ($lines as $line) {
            [$key, $text] = is_array($line) && count($line) === 2 && array_is_list($line) ? $line : [null, null];

            if (! in_array($key, $steps, true) || self::isNote($key) || ! is_string($text) || mb_strlen($text) > self::MAX_LINE_LENGTH || preg_match('/[\r\n]/', $text) === 1) {
                return null;
            }

            $clean[] = [$key, rtrim($text)];
        }

        return ['steps' => $steps, 'lines' => $clean];
    }

    /**
     * @param  array{steps: list<string>, lines: list<array{0: string, 1: string}>}  $structure
     * @return list<string>
     */
    public static function stepsWithoutCode(array $structure): array
    {
        $withCode = array_column(array_filter($structure['lines'], fn (array $line): bool => trim($line[1]) !== ''), 0);

        return array_values(array_diff(array_filter($structure['steps'], fn (string $key): bool => ! self::isNote($key)), $withCode));
    }

    /**
     * The seeder's lesson with the structure's code and steps. A seeder step keeps the seeder's text and outline;
     * $details has them for the added steps (and for steps that are gone from the seeder).
     *
     * @param  array<string, mixed>  $lesson
     * @param  array{steps: list<string>, lines: list<array{0: string, 1: string}>}  $structure
     * @param  array<string, array{text_en: string, text_ar: string, mark: string|null, title_en?: string, title_ar?: string}>  $details  by step key
     * @return array<string, mixed>
     */
    public static function build(array $lesson, array $structure, array $details): array
    {
        $original = self::byKey($lesson);
        $numbers = [];

        foreach ($structure['lines'] as $index => [$key]) {
            $numbers[$key][] = $index + 1;
        }

        $lesson['code'] = self::assemble($structure);
        $lesson['steps'] = array_map(function (string $key) use ($original, $details, $numbers): array {
            $step = $original[$key] ?? $details[$key] ?? [];
            $built = [
                'key' => $key,
                'lines' => $numbers[$key] ?? [],
                'mark' => $step['mark'] ?? null,
                'text_en' => $step['text_en'] ?? '',
                'text_ar' => $step['text_ar'] ?? '',
            ];

            return self::isNote($key)
                ? [...$built, 'type' => 'note', 'mark' => null, 'title_en' => $step['title_en'] ?? '', 'title_ar' => $step['title_ar'] ?? '']
                : $built;
        }, $structure['steps']);

        return $lesson;
    }

    /**
     * The lessons with the saved structures of their stage in place. A lesson whose full code was written by hand
     * also gets it as "manual_code": its full code and "Your turn" use it, its step screens keep the steps' code.
     *
     * @param  list<array<string, mixed>>  $lessons
     * @param  iterable<GuideLessonStructure>  $structures
     * @return list<array<string, mixed>>
     */
    public static function apply(array $lessons, iterable $structures): array
    {
        $byLesson = collect($structures)->keyBy('lesson_key');

        return array_map(function (array $lesson) use ($byLesson): array {
            $saved = $byLesson->get(GuideLessonTexts::key($lesson));

            if (! $saved) {
                return $lesson;
            }

            $built = self::build($lesson, $saved->structure(), $saved->details());

            return $saved->manual_code !== null ? [...$built, 'manual_code' => $saved->manual_code] : $built;
        }, $lessons);
    }

    /**
     * The seeder's steps by key.
     *
     * @param  array<string, mixed>  $lesson
     * @return array<string, array<string, mixed>>
     */
    public static function byKey(array $lesson): array
    {
        $steps = [];

        foreach (array_values($lesson['steps'] ?? []) as $index => $step) {
            $steps[self::key($step, $index)] = $step;
        }

        return $steps;
    }

    /**
     * What to outline in the result for an added step, read from its own code: the first element only it makes (html)
     * or the selector of the rule it writes in (css). Null when there is nothing to see, or it is not a plain selector.
     *
     * @param  array{steps: list<string>, lines: list<array{0: string, 1: string}>}  $structure
     */
    public static function markFor(string $key, array $structure, string $language): ?string
    {
        if (self::isNote($key)) {
            return null;
        }

        $own = array_filter($structure['lines'], fn (array $line): bool => $line[0] === $key && trim($line[1]) !== '');

        return match ($language) {
            'html' => self::elementIn(implode("\n", array_column($own, 1)), implode("\n", array_column($structure['lines'], 1))),
            'css' => self::selectorAt($structure['lines'], (int) array_key_first($own)),
            default => null,
        };
    }

    /**
     * The first element of $html that a selector finds nowhere else in the lesson: by id, class, link or tag name.
     */
    private static function elementIn(string $html, string $code): ?string
    {
        preg_match_all('/<([a-z][a-z0-9]*)\b([^>]*)>/i', $html, $tags, PREG_SET_ORDER);

        foreach ($tags as [, $tag, $attributes]) {
            $tag = strtolower($tag);

            if (in_array($tag, ['html', 'head', 'body', 'title', 'meta', 'link', 'script', 'style', 'br'], true)) {
                continue;
            }

            $selectors = [];

            foreach (['id' => '#%s', 'class' => '.%s', 'href' => '[href="%s"]'] as $attribute => $format) {
                if (preg_match('/\b'.$attribute.'\s*=\s*["\']\s*([\w#.:\/-]+)/i', $attributes, $value) === 1 && ($attribute === 'href' || preg_match('/^[a-z][\w-]*$/i', $value[1]) === 1)) {
                    $selectors[$tag.sprintf($format, $value[1])] = '/<'.$tag.'\b[^>]*\b'.$attribute.'\s*=\s*["\'][^"\']*(?<![\w-])'.preg_quote($value[1], '/').'(?![\w-])/i';
                }
            }

            $selectors[$tag] = '/<'.$tag.'\b/i';

            foreach ($selectors as $selector => $pattern) {
                if (preg_match_all($pattern, $html) === preg_match_all($pattern, $code)) {
                    return $selector;
                }
            }
        }

        return null;
    }

    /**
     * @param  list<array{0: string, 1: string}>  $lines
     */
    private static function selectorAt(array $lines, int $index): ?string
    {
        // A line inside a rule belongs to the rule that opened above it
        while ($index >= 0 && ! str_contains($lines[$index][1], '{')) {
            if (str_contains($lines[$index][1], '}')) {
                return null;
            }

            $index--;
        }

        if ($index < 0) {
            return null;
        }

        $selector = trim(preg_replace('/::?[a-z-]+(\([^)]*\))?/i', '', strstr($lines[$index][1], '{', true)));

        return preg_match('/^[a-z.#*][\w\s.#>+~,*-]*$/i', $selector) === 1 ? $selector : null;
    }
}
