<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

/**
 * The User Guide's steps: the one source of /guide and of the help sheet (the "?" icon).
 * Words (text, alt, legend) come from the lang file guide.php; the places to ring come from
 * resources/guide/screenshots-{locale}.json, measured by tools/guide-screenshots/shoot.py. A step's key joins the two and
 * names its picture: public/images/guide/{key}-{locale}.webp.
 */
final class UserGuide
{
    /** Pictures with numbered markers and a legend instead of rings. */
    private const MARKED = ['workspace-overview'];

    /**
     * The guide's sections as in the lang file, each step with its 'picture' (null while the file is missing).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function sections(): Collection
    {
        $locale = app()->getLocale();
        $places = self::places($locale);

        return collect(__('guide.sections'))->map(function (array $section) use ($locale, $places): array {
            foreach ($section['steps'] ?? [] as $key => $step) {
                $section['steps'][$key]['picture'] = self::picture($key, $step['alt'], $places[$key] ?? [], $locale);
            }

            return $section;
        });
    }

    /**
     * @return array<string, list<array{0: float, 1: float, 2: float, 3: float}>> step key => boxes in percent of the picture (x, y, width, height), from its left edge in both languages
     */
    public static function places(string $locale): array
    {
        $file = resource_path("guide/screenshots-{$locale}.json");

        return is_file($file) ? json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR) : [];
    }

    /**
     * Escaped text with file names, tags and shortcuts (index.html, <html>, Ctrl+S) isolated left-to-right inside Arabic sentences.
     */
    public static function text(string $text): HtmlString
    {
        return new HtmlString(preg_replace(
            '/\b[\w-]+\.(?:html|css|js)\b|\bCtrl\+[A-Z]\b|\b(?:lang|dir)=&quot;\w+&quot;/',
            '<code dir="ltr" class="help-code">$0</code>',
            e($text),
        ));
    }

    /**
     * @param  list<array{0: float, 1: float, 2: float, 3: float}>  $boxes
     * @return array{src: string, width: int, height: int, alt: string, marked: bool, boxes: list<string>}|null
     */
    private static function picture(string $key, string $alt, array $boxes, string $locale): ?array
    {
        $file = "images/guide/{$key}-{$locale}.webp";
        $size = is_file(public_path($file)) ? getimagesize(public_path($file)) : false;

        if (! $size) {
            return null;
        }

        return [
            // The time in the address: a retaken picture is never the old one from the browser's cache
            'src' => asset($file).'?v='.filemtime(public_path($file)),
            'width' => $size[0],
            'height' => $size[1],
            'alt' => $alt,
            'marked' => in_array($key, self::MARKED, true),
            'boxes' => array_map(
                fn (array $box): string => "inset-inline-start: {$box[0]}%; inset-block-start: {$box[1]}%; inline-size: {$box[2]}%; block-size: {$box[3]}%",
                $boxes,
            ),
        ];
    }
}
