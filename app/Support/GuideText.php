<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * Formats guide sentences that mention HTML, e.g. "Most tags have an opening tag <p> and a closing tag </p>."
 *
 * The text is escaped first, so nothing in it is rendered as real HTML. Then every snippet
 * (a whole element like <p>Hello</p>, a single tag like </p> or <img src="cat.jpg">, or an attribute
 * like name="value") is wrapped in <code dir="ltr">, isolated (unicode-bidi: isolate). Without that,
 * Arabic pages flip the brackets ("</p>" shows as "<p/>"). Code written between backticks
 * (`h1 { color: red; }`) is wrapped too, without the backticks. In Arabic text, every other run of
 * Latin code (a CSS declaration like color: white, a rule like .hero h1 { }, a semicolon or a call
 * like url(...)) is wrapped the same way, so its colons, brackets and semicolons stay where they were written.
 */
final class GuideText
{
    public const CODE_CLASS = 'rounded bg-[#502D55]/[0.07] px-1 py-px font-mono text-[0.875em] text-[#502D55]';

    /** Arabic letters and punctuation (، ؛ ؟ included). */
    private const ARABIC = '\x{0600}-\x{06FF}\x{0750}-\x{077F}\x{08A0}-\x{08FF}\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFF}';

    /**
     * Matched on the escaped text, left to right, longest form first:
     *   backticks: `h1 { color: red; }`
     *   element:   &lt;p&gt;Hello&lt;/p&gt;
     *   tag:       &lt;/p&gt;  &lt;img src=&quot;cat.jpg&quot;&gt;  &lt;!DOCTYPE html&gt;
     *   attribute: name=&quot;value&quot;
     */
    private const SNIPPET = '/'
        .'`[^`]+`|'
        // element content: one short word, no spaces — otherwise "<p> and a closing tag </p>" would join up
        .'&lt;([a-z][a-z0-9]*)(?:\s(?:(?!&gt;).)*?)?&gt;(?:(?!&lt;)\S){1,40}?&lt;\/\1&gt;'
        .'|&lt;[\/!]?[a-z][a-z0-9-]*(?:\s(?:(?!&gt;).)*?)?&gt;'
        .'|\b[a-z][a-z-]*=&quot;[^&]*&quot;'
        .'/iu';

    public static function format(?string $text): HtmlString
    {
        $escaped = e((string) $text);

        $formatted = preg_replace_callback(self::SNIPPET, fn (array $match): string => self::code(trim($match[0], '`')), $escaped) ?? $escaped;

        if (preg_match('/['.self::ARABIC.']/u', $formatted) === 1) {
            $formatted = self::isolateLatinCode($formatted);
        }

        return new HtmlString($formatted);
    }

    /**
     * One snippet (already escaped) as left-to-right code, isolated from the sentence around it.
     */
    private static function code(string $escaped): string
    {
        return '<code dir="ltr" style="unicode-bidi: isolate" class="'.self::CODE_CLASS.'">'.$escaped.'</code>';
    }

    /**
     * Wraps each run of Latin text between Arabic words that reads as code. Snippets already wrapped are left
     * alone; a plain word or name ("HTML", "index.html") is not code. The sentence's own punctuation around
     * the run (a colon before it, a full stop after it) stays outside.
     */
    private static function isolateLatinCode(string $formatted): string
    {
        $parts = preg_split('/(<code\b[^>]*>.*?<\/code>)/su', $formatted, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$formatted];
        $run = '/[^\s'.self::ARABIC.'](?:[^'.self::ARABIC.']*[^\s'.self::ARABIC.'])?/u';

        foreach ($parts as $index => $part) {
            if ($index % 2 === 1) {
                continue;
            }

            $parts[$index] = preg_replace_callback($run, function (array $match): string {
                preg_match('/^([:,!?\s]*)(.*?)([.,:!?]*)$/su', $match[0], $pieces);
                [, $before, $code, $after] = $pieces;

                $isCode = $code !== '' && preg_match('/[;{}=]|[a-z-]:\s*\S|\w\(/i', html_entity_decode($code, ENT_QUOTES)) === 1;

                return $isCode ? $before.self::code($code).$after : $match[0];
            }, $part) ?? $part;
        }

        return implode('', $parts);
    }
}
