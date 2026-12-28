<?php

namespace App\Support;

use App\Models\StageBuild;
use Dom\HTMLDocument;
use Symfony\Component\CssSelector\CssSelectorConverter;
use Throwable;

/**
 * The to-dos the admin added to a workspace file (stage_builds.added_todos). The original checks never change:
 *   {css: [{id, en, ar, required, type, selector, min, href, property, value, example}, …], …}
 * Guidance (required = false, only id, en and ar) is shown under the to-do list and never checked. A required one is
 * checked by App\Services\StageBuildVerifier like an original (StageBuild::forLearner), but only until the learner has
 * completed the stage. Its "example" is code that passes it: with every example the stage's sample solution passes.
 */
final class AddedTodos
{
    public const MAX_REQUIRED = 5;

    public const MAX_GUIDANCE = 5;

    private const MAX_COUNT = 50;

    /**
     * What a required to-do of each file can check, and the fields of each check.
     */
    public const TYPES = [
        'html' => ['title' => [], 'count' => ['selector', 'min'], 'text' => ['selector'], 'link' => ['href']],
        'css' => ['css' => ['selector', 'property', 'value']],
    ];

    /**
     * The shorthand that sets the same thing, so a learner may write either.
     */
    private const SHORTHANDS = '/^(background)-color$|^(margin|padding)-(?:top|right|bottom|left)$|^(list-style)-type$/';

    /**
     * @return list<array<string, mixed>>
     */
    public static function of(StageBuild $build, string $file): array
    {
        return array_values($build->added_todos[$file] ?? []);
    }

    /**
     * The checks of a file's required to-dos, as the verifier reads them. One that cannot be checked is left out:
     * a broken to-do must never stop a learner.
     *
     * @return list<array<string, mixed>>
     */
    public static function checks(StageBuild $build, string $file): array
    {
        return array_values(array_filter(array_map(
            fn (array $todo): ?array => ($todo['required'] ?? false) && self::fits($build, $file, $todo) ? self::check($todo) : null,
            self::of($build, $file),
        )));
    }

    /**
     * Whether this check can be asked for in this file of this stage.
     *
     * @param  array<string, mixed>  $todo
     */
    public static function fits(StageBuild $build, string $file, array $todo): bool
    {
        $type = (string) ($todo['type'] ?? '');

        if (! in_array($file, $build->visibleTabs(), true) || ! in_array($type, self::typesFor($build, $file), true)) {
            return false;
        }

        foreach (self::TYPES[$file][$type] as $field) {
            if ($field !== 'value' && trim((string) ($todo[$field] ?? '')) === '') {
                return false;
            }
        }

        return ! in_array('selector', self::TYPES[$file][$type], true) || self::isSelector((string) $todo['selector']);
    }

    /**
     * The check types a file offers. Only a stage that is a page of its own (the Introduction) has a <title>.
     *
     * @return list<string>
     */
    public static function typesFor(StageBuild $build, string $file): array
    {
        return array_values(array_filter(
            array_keys(self::TYPES[$file] ?? []),
            fn (string $type): bool => $type !== 'title' || $build->mode === StageBuild::MODE_DOCUMENT,
        ));
    }

    public static function isSelector(string $selector): bool
    {
        if (trim($selector) === '') {
            return false;
        }

        try {
            // Read by the same parser as the check itself (StageBuildVerifier::select)
            if (class_exists(HTMLDocument::class)) {
                HTMLDocument::createFromString('<!DOCTYPE html><title></title>', LIBXML_NOERROR)->querySelector($selector);
            } else {
                (new CssSelectorConverter(false))->toXPath($selector);
            }

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * The to-do as a check of the verifier: only what it reads, never the example.
     *
     * @param  array<string, mixed>  $todo
     * @return array<string, mixed>
     */
    public static function check(array $todo): array
    {
        $selector = trim((string) ($todo['selector'] ?? ''));

        return [
            ...match ($todo['type']) {
                'title' => ['type' => 'title_not_empty'],
                'count' => ['type' => 'element_count', 'selector' => $selector, 'min' => (int) $todo['min']],
                'text' => ['type' => 'element_text_not_empty', 'selector' => $selector],
                'link' => ['type' => 'links_to', 'hrefs' => [trim((string) $todo['href'])]],
                'css' => [
                    'type' => 'css_selector_matches', 'target' => $selector, 'property' => self::properties((string) $todo['property']),
                    ...(trim((string) ($todo['value'] ?? '')) === '' ? [] : ['value' => trim((string) $todo['value'])]),
                ],
            },
            'message_en' => $todo['en'],
            'message_ar' => $todo['ar'],
        ];
    }

    /**
     * The to-dos of one file that are shown but not checked. For a learner who completed the stage that is every one.
     *
     * @return list<string>
     */
    public static function optionalTexts(StageBuild $build, string $file, string $locale, bool $isCompleted): array
    {
        return array_values(array_map(
            fn (array $todo): string => (string) ($todo[$locale] ?? $todo['en']),
            array_filter(self::of($build, $file), fn (array $todo): bool => $isCompleted || ! ($todo['required'] ?? false)),
        ));
    }

    /**
     * The stage's sample solution with the examples of its required to-dos; null when the stage has no solution.
     *
     * @return array{html_code: string, css_code: string, js_code: string|null}|null
     */
    public static function solution(StageBuild $build): ?array
    {
        $code = GuideSolutions::ofStage($build->stage);

        if ($code === null) {
            return null;
        }

        foreach (array_keys(self::TYPES) as $file) {
            $examples = implode("\n", array_map(
                fn (array $todo): string => (string) ($todo['example'] ?? ''),
                array_filter(self::of($build, $file), fn (array $todo): bool => (bool) ($todo['required'] ?? false)),
            ));

            if (trim($examples) === '') {
                continue;
            }

            $end = $file === 'html' ? strripos($code['html_code'], '</body>') : false;
            $code[$file.'_code'] = $end === false
                ? $code[$file.'_code']."\n".$examples
                : substr_replace($code['html_code'], $examples."\n", $end, 0);
        }

        return $code;
    }

    /**
     * One to-do with only the fields its kind has, always in the same order (added-todos.js writes the same).
     *
     * @param  array<string, mixed>  $todo
     * @return array<string, mixed>
     */
    public static function clean(string $file, array $todo): array
    {
        $text = fn (string $field): string => is_scalar($todo[$field] ?? null) ? trim(WorkspaceSections::text((string) $todo[$field])) : '';
        $clean = ['id' => $text('id'), 'en' => $text('en'), 'ar' => $text('ar'), 'required' => (bool) ($todo['required'] ?? false)];

        if (! $clean['required']) {
            return $clean;
        }

        $clean['type'] = $text('type');

        foreach (self::TYPES[$file][$clean['type']] ?? [] as $field) {
            $clean[$field] = $field === 'min' ? (int) $text('min') : $text($field);
        }

        return [...$clean, 'example' => $text('example')];
    }

    /**
     * @param  list<array<string, mixed>>  $todos
     */
    public static function encode(array $todos): string
    {
        return json_encode($todos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * The sent list of one file; null when it is not such a list.
     *
     * @return list<array<string, mixed>>|null
     */
    public static function decode(string $file, mixed $json): ?array
    {
        $todos = is_string($json) ? json_decode($json, true) : null;

        if (! is_array($todos) || ! array_is_list($todos) || array_filter($todos, is_array(...)) !== $todos) {
            return null;
        }

        $todos = array_map(fn (array $todo): array => self::clean($file, $todo), $todos);
        $ids = array_column($todos, 'id');

        return $ids === array_unique($ids) && preg_grep('/^added-[a-z0-9]{1,20}$/D', $ids) === $ids ? $todos : null;
    }

    /**
     * What is wrong with the fields of one to-do: field => message.
     *
     * @param  array<string, mixed>  $todo
     * @return array<string, string>
     */
    public static function errors(StageBuild $build, string $file, array $todo): array
    {
        $errors = [];
        $limits = ['en' => 2000, 'ar' => 2000, 'example' => 2000, 'selector' => 200, 'href' => 200, 'property' => 100, 'value' => 200];

        foreach ($todo as $field => $value) {
            if (isset($limits[$field]) && $value === '' && $field !== 'value') {
                $errors[$field] = __('admin.content.lessons.required');
            } elseif (isset($limits[$field]) && mb_strlen($value) > $limits[$field]) {
                $errors[$field] = __('admin.content.lessons.too_long', ['max' => $limits[$field]]);
            }
        }

        if (! $todo['required']) {
            return $errors;
        }

        if (! in_array($todo['type'], self::typesFor($build, $file), true)) {
            return ['type' => __('validation.in', ['attribute' => __('admin.workspace.added.type')]), ...$errors];
        }

        if (isset($todo['min']) && ($todo['min'] < 1 || $todo['min'] > self::MAX_COUNT)) {
            $errors['min'] = __('validation.between.numeric', ['attribute' => __('admin.workspace.added.min'), 'min' => 1, 'max' => self::MAX_COUNT]);
        }

        if (isset($todo['selector']) && ! isset($errors['selector']) && ! self::isSelector($todo['selector'])) {
            $errors['selector'] = __('admin.workspace.added.selector_error');
        }

        if (isset($todo['property']) && ! isset($errors['property']) && preg_match('/^-{0,2}[a-z][a-z-]*$/iD', $todo['property']) !== 1) {
            $errors['property'] = __('validation.regex', ['attribute' => __('admin.workspace.added.property')]);
        }

        return $errors;
    }

    /**
     * The to-dos that become required with this change: new ones, guidance made required, and a required one whose
     * check is another one now. A new text or example asks nothing new of learners.
     *
     * @return array<string, list<array<string, mixed>>> file => to-dos
     */
    public static function newlyRequired(?StageBuild $before, StageBuild $after): array
    {
        $rule = fn (array $todo): string => LessonUpdater::fingerprint(array_diff_key(self::check($todo), ['message_en' => true, 'message_ar' => true]));
        $found = [];

        foreach ($after->visibleTabs() as $file) {
            $required = fn (StageBuild $build) => collect(self::of($build, $file))->filter(fn (array $todo): bool => ($todo['required'] ?? false) && self::fits($build, $file, $todo));
            $known = $before === null ? collect() : $required($before)->mapWithKeys(fn (array $todo): array => [$todo['id'] => $rule($todo)]);
            $found[$file] = $required($after)->reject(fn (array $todo): bool => $known->get($todo['id']) === $rule($todo))->values()->all();
        }

        return array_filter($found);
    }

    /**
     * What the admin confirms before these to-dos become required: another list needs another confirmation.
     *
     * @param  array<string, list<array<string, mixed>>>  $todos
     */
    public static function confirmation(array $todos): string
    {
        return LessonUpdater::fingerprint(array_map(fn (array $list): array => array_map(fn (array $todo): array => [$todo['id'], self::check($todo)], $list), $todos));
    }

    /**
     * @return list<string>
     */
    private static function properties(string $property): array
    {
        $property = strtolower(trim($property));

        return preg_match(self::SHORTHANDS, $property, $found) === 1 ? [$property, end($found)] : [$property];
    }
}
