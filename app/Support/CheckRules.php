<?php

namespace App\Support;

use App\Services\StageBuildVerifier;

/**
 * Says exactly what a workspace check (stage_builds.checks, run by App\Services\StageBuildVerifier) accepts and
 * refuses, for the AI mentor: so a hint never suggests a value the check rejects. Always English (it is part of the
 * prompt); learners never see it. The words for the admin are in WorkspaceChecks.
 */
final class CheckRules
{
    /**
     * @param  array<string, mixed>  $check
     */
    public static function text(array $check): string
    {
        $parts = array_map(fn (mixed $part): string => self::text((array) $part), array_values((array) ($check['checks'] ?? [])));
        $selector = self::code($check['selector'] ?? $check['target'] ?? []);

        return match ($check['type'] ?? null) {
            'all_of' => 'all of these: '.self::numbered($parts),
            'any_of' => 'one of these is enough: '.self::numbered($parts),
            'title_not_empty' => 'the `<title>` has text in it',
            'element_count' => self::count($check, $selector),
            'element_text_not_empty' => "at least one element matches {$selector}, and every one of them has text in it",
            'links_to' => 'there is a link'.(($check['within'] ?? '') === '' ? '' : ' inside '.self::code($check['within'])).' to each of these addresses, written exactly so: '.self::code($check['hrefs'] ?? [], ', '),
            'labels_match' => 'every `<label>` belongs to a field: its `for` is the `id` of a field, or the field is inside it',
            'css_selector_matches', 'css_rule_sets' => self::style($check, $selector),
            'readable_text' => "the text of {$selector} has a contrast of at least ".($check['min'] ?? StageBuildVerifier::READABLE_CONTRAST).':1 with the colour behind it (text on a picture is not measured)',
            'js_selector_matches' => "the code finds {$selector} with `querySelector`, `querySelectorAll`, `getElementById`, `getElementsByTagName` or `getElementsByClassName` and a plain text selector",
            'js_pattern' => 'the code, without its comments, matches the regular expression `'.($check['pattern'] ?? '').'`',
            default => 'a check of the type `'.($check['type'] ?? '?').'`',
        };
    }

    /**
     * @param  array<string, mixed>  $check
     */
    private static function count(array $check, string $selector): string
    {
        $min = (int) ($check['min'] ?? 0);
        $max = isset($check['max']) ? (int) $check['max'] : null;

        return match (true) {
            $max === null => "at least {$min}",
            $min === $max => "exactly {$min}",
            default => "between {$min} and {$max}",
        }." of {$selector} on the page";
    }

    /**
     * @param  array<string, mixed>  $check
     */
    private static function style(array $check, string $selector): string
    {
        $state = isset($check['state']) ? ' with `:'.$check['state'].'` in its selector (no other state counts)' : '';
        $value = match (true) {
            isset($check['value']) => 'to exactly '.self::code($check['value']),
            isset($check['values']) => 'to one of these values: '.self::code($check['values'], ', '),
            isset($check['contains']) => 'to a value that has '.self::code($check['contains']).' in it',
            default => 'to any value',
        };

        // color_only says something about backgrounds only
        if ($check['color_only'] ?? false) {
            $value .= ', where a background must be a colour (a name, `#hex`, `rgb()`, `hsl()` or a variable that holds a colour) and never a picture or a gradient';
        }

        $media = match (true) {
            (bool) ($check['media_only'] ?? false) => '; only a rule inside `@media` counts',
            (bool) ($check['allow_media'] ?? false) => '',
            default => '; a rule inside `@media` does not count',
        };

        return "a CSS rule for {$selector}{$state} sets ".self::code($check['property'] ?? [])." {$value}{$media}";
    }

    /**
     * @param  list<string>  $parts
     */
    private static function numbered(array $parts): string
    {
        return implode('; ', array_map(fn (string $part, int $index): string => '('.($index + 1).') '.$part, $parts, array_keys($parts)));
    }

    private static function code(mixed $names, string $glue = ' or '): string
    {
        return implode($glue, array_map(fn (mixed $name): string => '`'.$name.'`', (array) $names));
    }
}
