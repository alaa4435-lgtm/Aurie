<?php

namespace App\Support;

use App\Models\User;
use Closure;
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

        return self::withPictures(
            __('guide.sections'),
            self::places($locale),
            self::MARKED,
            fn (string $key): string => public_path("images/guide/{$key}-{$locale}.webp"),
            fn (string $key): string => asset("images/guide/{$key}-{$locale}.webp"),
        );
    }

    /**
     * Sections of a guide with every step's 'picture' added; also used by App\Support\AdminGuide.
     *
     * @param  list<array<string, mixed>>  $sections
     * @param  array<string, list<array{0: float, 1: float, 2: float, 3: float}>>  $places
     * @param  list<string>  $marked
     * @param  Closure(string): string  $file  step key => the picture on the disk
     * @param  Closure(string): string  $url  step key => its address
     * @return Collection<int, array<string, mixed>>
     */
    public static function withPictures(array $sections, array $places, array $marked, Closure $file, Closure $url): Collection
    {
        return collect($sections)->map(function (array $section) use ($places, $marked, $file, $url): array {
            foreach ($section['steps'] ?? [] as $key => $step) {
                $section['steps'][$key]['picture'] = self::picture($file($key), $url($key), $step['alt'], $places[$key] ?? [], in_array($key, $marked, true));
            }

            return $section;
        });
    }

    /**
     * The guide an account may read: admins have their own. $query goes to the User Guide only (?from=, its breadcrumb).
     *
     * @param  array<string, string>  $query
     */
    public static function urlFor(?User $user, array $query = []): string
    {
        return $user?->isAdmin() ? route('admin.guide') : route('guide', $query);
    }

    /**
     * @return array<string, list<array{0: float, 1: float, 2: float, 3: float}>> step key => boxes in percent of the picture (x, y, width, height), from its left edge in both languages
     */
    public static function places(string $locale): array
    {
        return self::readPlaces(resource_path("guide/screenshots-{$locale}.json"));
    }

    /**
     * @return array<string, list<array{0: float, 1: float, 2: float, 3: float}>>
     */
    public static function readPlaces(string $file): array
    {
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
    private static function picture(string $file, string $url, string $alt, array $boxes, bool $isMarked): ?array
    {
        $size = is_file($file) ? getimagesize($file) : false;

        if (! $size) {
            return null;
        }

        return [
            // The time in the address: a retaken picture is never the old one from the browser's cache
            'src' => $url.'?v='.filemtime($file),
            'width' => $size[0],
            'height' => $size[1],
            'alt' => $alt,
            'marked' => $isMarked,
            'boxes' => array_map(
                fn (array $box): string => "inset-inline-start: {$box[0]}%; inset-block-start: {$box[1]}%; inline-size: {$box[2]}%; block-size: {$box[3]}%",
                $boxes,
            ),
        ];
    }
}
