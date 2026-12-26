<?php

namespace App\Support;

/**
 * Puts the workspace checks (stage_builds.checks, run by App\Services\StageBuildVerifier) into words for the admin:
 * a short name of each check, and the names it looks for (tags, classes, ids, link targets). Read only.
 */
final class WorkspaceChecks
{
    /**
     * One short name per check; an all_of item gives one per part. Code stands between backticks (GuideText).
     *
     * @param  array<string, mixed>  $check
     * @return list<string>
     */
    public static function describe(array $check): array
    {
        if (($check['type'] ?? null) === 'all_of') {
            return array_merge(...array_map(fn (mixed $part): array => self::describe((array) $part), array_values((array) ($check['checks'] ?? []))));
        }

        // Several valid ways: one line, "this or that"
        if (($check['type'] ?? null) === 'any_of') {
            return [implode(' '.__('admin.workspace.checks.or').' ', array_merge(...array_map(fn (mixed $part): array => self::describe((array) $part), array_values((array) ($check['checks'] ?? [])))))];
        }

        $selector = self::code((array) ($check['selector'] ?? $check['target'] ?? $check['within'] ?? []));

        return [match ($check['type'] ?? null) {
            'title_not_empty' => __('admin.workspace.checks.title'),
            'element_count' => self::count($check, $selector),
            'element_text_not_empty' => __('admin.workspace.checks.text', ['selector' => $selector]),
            'links_to' => __('admin.workspace.checks.links', ['links' => self::code((array) ($check['hrefs'] ?? []), ' ')]),
            'labels_match' => __('admin.workspace.checks.labels', ['selector' => $selector]),
            'css_selector_matches', 'css_rule_sets' => self::style($check, $selector),
            'readable_text' => __('admin.workspace.checks.readable', ['selector' => $selector]),
            'js_selector_matches' => __('admin.workspace.checks.js_finds', ['selector' => $selector]),
            'js_pattern' => __('admin.workspace.checks.js_uses', ['words' => self::code(self::words((string) ($check['pattern'] ?? '')))]),
            default => __('admin.workspace.checks.other', ['type' => '`'.($check['type'] ?? '?').'`']),
        }];
    }

    /**
     * The names a file's checks look for, each once: <nav>, .logo, #about, href="#projects".
     *
     * @param  list<array<string, mixed>>  $checks
     * @return list<string>
     */
    public static function names(array $checks): array
    {
        $names = [];

        foreach ($checks as $check) {
            foreach (['selector', 'target', 'within'] as $key) {
                foreach ((array) ($check[$key] ?? []) as $selector) {
                    array_push($names, ...self::selectorNames((string) $selector));
                }
            }

            foreach ((array) ($check['hrefs'] ?? []) as $href) {
                $names[] = 'href="'.$href.'"';
            }

            if (($check['type'] ?? null) === 'title_not_empty') {
                $names[] = '<title>';
            }

            array_push($names, ...self::names(array_values(array_map(fn (mixed $part): array => (array) $part, (array) ($check['checks'] ?? [])))));
        }

        return array_values(array_unique($names));
    }

    /**
     * Whether lesson or starter code holds a name from names(): a tag in HTML or as a CSS / JavaScript selector,
     * a class or id anywhere as a whole word (class="logo", .logo, querySelector('.logo')), a link target as href.
     * In an HTML file only real tags and class and id attributes count, never the words of its text.
     */
    public static function isInCode(string $name, string $code, string $file = 'all'): bool
    {
        if ($file === 'html' && ! str_starts_with($name, 'href=')) {
            $word = preg_quote(trim($name, '<>.#'), '/');

            return preg_match(match ($name[0]) {
                '<' => '/<'.$word.'(?![\w-])/i',
                '#' => '/(?<![\w-])id\s*=\s*["\']?'.$word.'(?![\w-])/i',
                default => '/(?<![\w-])class\s*=\s*(?:"[^"]*|\'[^\']*|)(?<![\w-])'.$word.'(?![\w-])/i',
            }, $code) === 1;
        }

        if (str_starts_with($name, 'href=')) {
            $link = preg_quote(substr($name, 6, -1), '/');

            return preg_match('/href\s*=\s*["\']?'.$link.'(?=["\'\s>]|$)/i', $code) === 1;
        }

        if (str_starts_with($name, '<')) {
            $tag = preg_quote(trim($name, '<>'), '/');

            return preg_match('/<'.$tag.'(?![\w-])|(?<![\w.#<\/-])'.$tag.'(?![\w-])[^<>;{}\n]*[{,\'"]/i', $code) === 1;
        }

        return preg_match('/(?<![\w-])'.preg_quote(substr($name, 1), '/').'(?![\w-])/', $code) === 1;
    }

    /**
     * Whether an instruction names it. Only spellings that can be nothing else than the code: "menu" or "title" in a
     * sentence is an ordinary word, .menu, <title> and h1 are not.
     */
    public static function isInText(string $name, string $text): bool
    {
        if (str_starts_with($name, 'href=')) {
            return str_contains($text, substr($name, 6, -1));
        }

        if (str_starts_with($name, '<')) {
            $tag = preg_quote(trim($name, '<>'), '/');

            return preg_match('/<'.$tag.'(?![\w-])/i', $text) === 1
                || (preg_match('/^(h[1-6]|nav|img|ul|ol|li)$/', $tag) === 1 && preg_match('/(?<![\w<.#-])'.$tag.'(?![\w-])/i', $text) === 1);
        }

        return preg_match('/(?<![\w-])'.preg_quote($name, '/').'(?![\w-])/', $text) === 1;
    }

    /**
     * @return list<string>
     */
    private static function selectorNames(string $selector): array
    {
        // What must not be there, attributes and states (:hover) are no names; :is(input, textarea) holds two
        $plain = preg_replace(['/\[[^\]]*\]/', '/:not\([^)]*\)/', '/::?[a-z-]+/i'], ' ', $selector) ?? '';
        preg_match_all('/[.#]?[A-Za-z_][\w-]*/', $plain, $found);

        return array_map(fn (string $name): string => in_array($name[0], ['.', '#'], true) ? $name : "<{$name}>", $found[0]);
    }

    /**
     * @param  array<string, mixed>  $check
     */
    private static function count(array $check, string $selector): string
    {
        $min = (int) ($check['min'] ?? 0);
        $max = $check['max'] ?? null;

        return __('admin.workspace.checks.'.match (true) {
            $max === null => 'at_least',
            $min === (int) $max => 'exactly',
            default => 'between',
        }, ['min' => $min, 'max' => (int) $max, 'selector' => $selector]);
    }

    /**
     * @param  array<string, mixed>  $check
     */
    private static function style(array $check, string $selector): string
    {
        $all = array_values((array) ($check['property'] ?? []));
        // "background" speaks for background-color, "border-radius" for the single corners
        $properties = array_values(array_filter($all, fn (string $property): bool => ! collect($all)->contains(
            fn (string $other): bool => $other !== $property
                && (str_starts_with($property, $other.'-') || ($other === 'border-radius' && str_ends_with($property, '-radius'))),
        )));
        $value = $check['value'] ?? ((array) ($check['values'] ?? $check['contains'] ?? []))[0] ?? null;

        if ($value !== null) {
            $properties = array_map(fn (string $property): string => "{$property}: {$value}", $properties);
        }

        return __('admin.workspace.checks.'.match (true) {
            ($check['state'] ?? null) === 'hover' => 'style_hover',
            isset($check['state']) => 'style_focus',
            (bool) ($check['media_only'] ?? false) => 'style_media',
            default => 'style',
        }, ['selector' => $selector, 'property' => self::code($properties, ' '.__('admin.workspace.checks.or').' ')]);
    }

    /**
     * The JavaScript words a pattern looks for: getFullYear, textContent.
     *
     * @return list<string>
     */
    private static function words(string $pattern): array
    {
        preg_match_all('/[A-Za-z]{3,}/', preg_replace('/\\\\[A-Za-z]/', ' ', $pattern) ?? '', $found);

        return $found[0];
    }

    /**
     * @param  array<mixed>  $parts
     */
    private static function code(array $parts, ?string $glue = null): string
    {
        return implode($glue ?? ' '.__('admin.workspace.checks.or').' ', array_map(fn (mixed $part): string => '`'.$part.'`', $parts));
    }
}
