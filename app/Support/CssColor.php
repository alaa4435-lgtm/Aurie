<?php

namespace App\Support;

/**
 * CSS colours as the workspace checks need them: read a colour (name, #hex, rgb(), hsl()), find one inside a
 * "background" shorthand, and the WCAG contrast ratio between two colours.
 */
final class CssColor
{
    /** The CSS named colours as #rrggbb. */
    private const NAMES = [
        'aliceblue' => 'f0f8ff', 'antiquewhite' => 'faebd7', 'aqua' => '00ffff', 'aquamarine' => '7fffd4', 'azure' => 'f0ffff',
        'beige' => 'f5f5dc', 'bisque' => 'ffe4c4', 'black' => '000000', 'blanchedalmond' => 'ffebcd', 'blue' => '0000ff',
        'blueviolet' => '8a2be2', 'brown' => 'a52a2a', 'burlywood' => 'deb887', 'cadetblue' => '5f9ea0', 'chartreuse' => '7fff00',
        'chocolate' => 'd2691e', 'coral' => 'ff7f50', 'cornflowerblue' => '6495ed', 'cornsilk' => 'fff8dc', 'crimson' => 'dc143c',
        'cyan' => '00ffff', 'darkblue' => '00008b', 'darkcyan' => '008b8b', 'darkgoldenrod' => 'b8860b', 'darkgray' => 'a9a9a9',
        'darkgreen' => '006400', 'darkgrey' => 'a9a9a9', 'darkkhaki' => 'bdb76b', 'darkmagenta' => '8b008b', 'darkolivegreen' => '556b2f',
        'darkorange' => 'ff8c00', 'darkorchid' => '9932cc', 'darkred' => '8b0000', 'darksalmon' => 'e9967a', 'darkseagreen' => '8fbc8f',
        'darkslateblue' => '483d8b', 'darkslategray' => '2f4f4f', 'darkslategrey' => '2f4f4f', 'darkturquoise' => '00ced1', 'darkviolet' => '9400d3',
        'deeppink' => 'ff1493', 'deepskyblue' => '00bfff', 'dimgray' => '696969', 'dimgrey' => '696969', 'dodgerblue' => '1e90ff',
        'firebrick' => 'b22222', 'floralwhite' => 'fffaf0', 'forestgreen' => '228b22', 'fuchsia' => 'ff00ff', 'gainsboro' => 'dcdcdc',
        'ghostwhite' => 'f8f8ff', 'gold' => 'ffd700', 'goldenrod' => 'daa520', 'gray' => '808080', 'green' => '008000',
        'greenyellow' => 'adff2f', 'grey' => '808080', 'honeydew' => 'f0fff0', 'hotpink' => 'ff69b4', 'indianred' => 'cd5c5c',
        'indigo' => '4b0082', 'ivory' => 'fffff0', 'khaki' => 'f0e68c', 'lavender' => 'e6e6fa', 'lavenderblush' => 'fff0f5',
        'lawngreen' => '7cfc00', 'lemonchiffon' => 'fffacd', 'lightblue' => 'add8e6', 'lightcoral' => 'f08080', 'lightcyan' => 'e0ffff',
        'lightgoldenrodyellow' => 'fafad2', 'lightgray' => 'd3d3d3', 'lightgreen' => '90ee90', 'lightgrey' => 'd3d3d3', 'lightpink' => 'ffb6c1',
        'lightsalmon' => 'ffa07a', 'lightseagreen' => '20b2aa', 'lightskyblue' => '87cefa', 'lightslategray' => '778899', 'lightslategrey' => '778899',
        'lightsteelblue' => 'b0c4de', 'lightyellow' => 'ffffe0', 'lime' => '00ff00', 'limegreen' => '32cd32', 'linen' => 'faf0e6',
        'magenta' => 'ff00ff', 'maroon' => '800000', 'mediumaquamarine' => '66cdaa', 'mediumblue' => '0000cd', 'mediumorchid' => 'ba55d3',
        'mediumpurple' => '9370db', 'mediumseagreen' => '3cb371', 'mediumslateblue' => '7b68ee', 'mediumspringgreen' => '00fa9a', 'mediumturquoise' => '48d1cc',
        'mediumvioletred' => 'c71585', 'midnightblue' => '191970', 'mintcream' => 'f5fffa', 'mistyrose' => 'ffe4e1', 'moccasin' => 'ffe4b5',
        'navajowhite' => 'ffdead', 'navy' => '000080', 'oldlace' => 'fdf5e6', 'olive' => '808000', 'olivedrab' => '6b8e23',
        'orange' => 'ffa500', 'orangered' => 'ff4500', 'orchid' => 'da70d6', 'palegoldenrod' => 'eee8aa', 'palegreen' => '98fb98',
        'paleturquoise' => 'afeeee', 'palevioletred' => 'db7093', 'papayawhip' => 'ffefd5', 'peachpuff' => 'ffdab9', 'peru' => 'cd853f',
        'pink' => 'ffc0cb', 'plum' => 'dda0dd', 'powderblue' => 'b0e0e6', 'purple' => '800080', 'rebeccapurple' => '663399',
        'red' => 'ff0000', 'rosybrown' => 'bc8f8f', 'royalblue' => '4169e1', 'saddlebrown' => '8b4513', 'salmon' => 'fa8072',
        'sandybrown' => 'f4a460', 'seagreen' => '2e8b57', 'seashell' => 'fff5ee', 'sienna' => 'a0522d', 'silver' => 'c0c0c0',
        'skyblue' => '87ceeb', 'slateblue' => '6a5acd', 'slategray' => '708090', 'slategrey' => '708090', 'snow' => 'fffafa',
        'springgreen' => '00ff7f', 'steelblue' => '4682b4', 'tan' => 'd2b48c', 'teal' => '008080', 'thistle' => 'd8bfd8',
        'tomato' => 'ff6347', 'turquoise' => '40e0d0', 'violet' => 'ee82ee', 'wheat' => 'f5deb3', 'white' => 'ffffff',
        'whitesmoke' => 'f5f5f5', 'yellow' => 'ffff00', 'yellowgreen' => '9acd32',
    ];

    /**
     * A colour as [red, green, blue, alpha] (0–255, alpha 0–1); null when the text is not a colour this reads.
     *
     * @return array{0: float, 1: float, 2: float, 3: float}|null
     */
    public static function parse(string $value): ?array
    {
        $value = strtolower(trim($value));

        if ($value === 'transparent') {
            return [0.0, 0.0, 0.0, 0.0];
        }

        if (isset(self::NAMES[$value])) {
            $value = '#'.self::NAMES[$value];
        }

        if (preg_match('/^#([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/', $value, $match)) {
            $hex = strlen($match[1]) <= 4 ? implode('', array_map(fn (string $c): string => $c.$c, str_split($match[1]))) : $match[1];
            $alpha = strlen($hex) === 8 ? hexdec(substr($hex, 6, 2)) / 255 : 1.0;

            return [(float) hexdec(substr($hex, 0, 2)), (float) hexdec(substr($hex, 2, 2)), (float) hexdec(substr($hex, 4, 2)), $alpha];
        }

        if (preg_match('/^(rgba?|hsla?)\((.*)\)$/', $value, $match)) {
            $parts = preg_split('/\s*[,\/]\s*|\s+/', trim($match[2]), -1, PREG_SPLIT_NO_EMPTY);

            if (count($parts) < 3) {
                return null;
            }

            $alpha = isset($parts[3]) ? self::number($parts[3], 1) : 1.0;

            if (str_starts_with($match[1], 'rgb')) {
                return [self::number($parts[0], 255), self::number($parts[1], 255), self::number($parts[2], 255), $alpha];
            }

            return [...self::hslToRgb((float) $parts[0], self::number($parts[1], 1), self::number($parts[2], 1)), $alpha];
        }

        return null;
    }

    /**
     * The colour inside a "background" shorthand (background: teal url(a.png) no-repeat), if it has one.
     *
     * @return array{0: float, 1: float, 2: float, 3: float}|null
     */
    public static function inShorthand(string $value): ?array
    {
        // Split on spaces outside brackets: rgb(0, 0, 0) stays one token
        preg_match_all('/[a-z-]+\([^)]*\)|[^\s,]+/i', $value, $tokens);

        foreach ($tokens[0] as $token) {
            if (($color = self::parse($token)) !== null) {
                return $color;
            }
        }

        return null;
    }

    /** True when a value holds a colour CSS knows but this cannot read: var(--x), currentcolor, oklch(…), color-mix(…). */
    public static function isUnreadable(string $value): bool
    {
        return preg_match('/(?<![\w-])(?:(?:var|color|color-mix|light-dark|hwb|lab|lch|oklab|oklch)\s*\(|currentcolor(?![\w-]))/i', $value) === 1;
    }

    /** True when a background value paints a picture: url(…) or a gradient. */
    public static function isPicture(string $value): bool
    {
        return preg_match('/\burl\s*\(|gradient\s*\(|\bimage-set\s*\(/i', $value) === 1;
    }

    /**
     * The WCAG contrast ratio of a text colour on a background colour (1 to 21). A see-through
     * colour is first laid on the one below it (the background on white).
     *
     * @param  array{0: float, 1: float, 2: float, 3: float}  $text
     * @param  array{0: float, 1: float, 2: float, 3: float}  $background
     */
    public static function contrast(array $text, array $background): float
    {
        $background = self::over($background, [255.0, 255.0, 255.0, 1.0]);
        $text = self::over($text, $background);

        $lighter = max(self::luminance($text), self::luminance($background));
        $darker = min(self::luminance($text), self::luminance($background));

        return ($lighter + 0.05) / ($darker + 0.05);
    }

    /**
     * @param  array{0: float, 1: float, 2: float, 3: float}  $top
     * @param  array{0: float, 1: float, 2: float, 3: float}  $below
     * @return array{0: float, 1: float, 2: float, 3: float}
     */
    private static function over(array $top, array $below): array
    {
        $alpha = $top[3];

        return [
            $top[0] * $alpha + $below[0] * (1 - $alpha),
            $top[1] * $alpha + $below[1] * (1 - $alpha),
            $top[2] * $alpha + $below[2] * (1 - $alpha),
            1.0,
        ];
    }

    /**
     * @param  array{0: float, 1: float, 2: float, 3: float}  $color
     */
    private static function luminance(array $color): float
    {
        $channel = function (float $value): float {
            $value /= 255;

            return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        };

        return 0.2126 * $channel($color[0]) + 0.7152 * $channel($color[1]) + 0.0722 * $channel($color[2]);
    }

    /** A number, or a percentage of $scale ("50%" of 255). */
    private static function number(string $value, float $scale): float
    {
        return str_ends_with($value, '%') ? (float) rtrim($value, '%') / 100 * $scale : (float) $value;
    }

    /**
     * @return array{0: float, 1: float, 2: float}
     */
    private static function hslToRgb(float $hue, float $saturation, float $lightness): array
    {
        $hue = fmod(fmod($hue, 360) + 360, 360) / 360;
        $q = $lightness < 0.5 ? $lightness * (1 + $saturation) : $lightness + $saturation - $lightness * $saturation;
        $p = 2 * $lightness - $q;
        $channel = function (float $t) use ($p, $q): float {
            $t = $t < 0 ? $t + 1 : ($t > 1 ? $t - 1 : $t);

            return match (true) {
                $t < 1 / 6 => $p + ($q - $p) * 6 * $t,
                $t < 1 / 2 => $q,
                $t < 2 / 3 => $p + ($q - $p) * (2 / 3 - $t) * 6,
                default => $p,
            };
        };

        return [$channel($hue + 1 / 3) * 255, $channel($hue) * 255, $channel($hue - 1 / 3) * 255];
    }
}
