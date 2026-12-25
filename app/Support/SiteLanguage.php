<?php

namespace App\Support;

/**
 * The language of a learner's website: English (left to right) or Arabic (right to left). One language per site;
 * there is no translation. It decides the <html lang dir> of the Stage 0 starter and of the assembled website.
 */
final class SiteLanguage
{
    public const ENGLISH = 'en';

    public const ARABIC = 'ar';

    /** @var list<string> */
    public const ALL = [self::ENGLISH, self::ARABIC];

    /**
     * The attributes of the page's <html> tag for a language.
     *
     * @return array{lang: string, dir: string}
     */
    public static function attributes(string $language): array
    {
        return $language === self::ARABIC ? ['lang' => 'ar', 'dir' => 'rtl'] : ['lang' => 'en', 'dir' => 'ltr'];
    }

    /**
     * The opening <html> tag for these attributes; dir is left out for a left-to-right page (its default).
     *
     * @param  array{lang: string, dir: string}  $attributes
     */
    public static function tag(array $attributes): string
    {
        return '<html lang="'.e($attributes['lang']).'"'.($attributes['dir'] === 'ltr' ? '' : ' dir="'.e($attributes['dir']).'"').'>';
    }

    /**
     * A starter page in the project's language: a bare <html> becomes <html lang="ar" dir="rtl"> (or lang="en").
     * A tag that already has attributes (an admin's own starter) is kept as it is.
     */
    public static function starter(string $html, string $language): string
    {
        return (string) preg_replace('/<html\s*>/i', self::tag(self::attributes($language)), $html, 1);
    }

    /**
     * The lang and dir the learner wrote on their page's <html> tag, or null when the page has no <html> tag with a
     * lang. Only a plain language code and ltr / rtl / auto are taken; anything else falls back to the language.
     *
     * @return array{lang: string, dir: string}|null
     */
    public static function fromPage(string $html): ?array
    {
        if (preg_match('/<html\b([^>]*)>/i', (string) preg_replace('/<!--.*?(-->|$)/s', '', $html), $tag) !== 1) {
            return null;
        }

        $value = fn (string $name): ?string => preg_match('/\b'.$name.'\s*=\s*(["\']?)([^"\'\s>]*)\1/i', $tag[1], $found) === 1 ? strtolower($found[2]) : null;
        $lang = $value('lang');

        if ($lang === null || preg_match('/^[a-z]{2,3}(-[a-z0-9]{2,8})*$/', $lang) !== 1) {
            return null;
        }

        $dir = $value('dir');
        $primary = explode('-', $lang)[0];

        return [
            'lang' => $lang,
            'dir' => in_array($dir, ['ltr', 'rtl', 'auto'], true) ? $dir : (in_array($primary, ['ar', 'fa', 'he', 'ur'], true) ? 'rtl' : 'ltr'),
        ];
    }
}
