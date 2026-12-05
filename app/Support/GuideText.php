<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * Formats guide sentences that mention HTML, e.g. "Most tags have an opening tag <p> and a closing tag </p>."
 *
 * The text is escaped first, so nothing in it is rendered as real HTML. Then every snippet
 * (a whole element like <p>Hello</p>, a single tag like </p> or <img src="cat.jpg">, or an attribute
 * like name="value") is wrapped in <code dir="ltr">. Without that, Arabic pages flip the
 * brackets ("</p>" shows as "<p/>"). Code written between backticks (`h1 { color: red; }`) is
 * wrapped too, without the backticks.
 */
final class GuideText
{
    public const CODE_CLASS = 'rounded bg-[#502D55]/[0.07] px-1 py-px font-mono text-[0.875em] text-[#502D55]';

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

        $formatted = preg_replace_callback(
            self::SNIPPET,
            fn (array $match): string => '<code dir="ltr" class="'.self::CODE_CLASS.'">'.trim($match[0], '`').'</code>',
            $escaped,
        );

        return new HtmlString($formatted ?? $escaped);
    }
}
