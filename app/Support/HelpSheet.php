<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

/**
 * The questions of the help sheet (the "?" icon). All text comes from the User Guide's lang file (guide.sections):
 * every section and every FAQ item has a 'topic', and this class only groups them and places the screenshots.
 */
final class HelpSheet
{
    /** Topic chips after "All", in the order the questions are listed. */
    public const TOPICS = ['start', 'build', 'publish', 'account'];

    /**
     * Where each guide screenshot goes: the step (from 1) that names a button visible in it, and that button's
     * box in the picture's own pixels [x, y, width, height]. The Arabic screens are not exact mirrors.
     */
    private const SCREENSHOTS = [
        'account' => ['step' => 3, 'en' => [858, 646, 384, 48], 'ar' => [158, 646, 384, 48]],
        'template' => ['step' => 2, 'en' => [319, 559, 340, 44], 'ar' => [741, 507, 340, 44]],
        'lesson' => ['step' => 4, 'en' => [1052, 808, 192, 51], 'ar' => [156, 808, 192, 51]],
        'workspace' => ['step' => 3, 'en' => [20, 821, 448, 40], 'ar' => [932, 821, 448, 40]],
        'mentor' => ['step' => 2, 'en' => [1192, 83, 78, 37], 'ar' => [101, 83, 85, 37]],
        'certificate' => ['step' => 3, 'en' => [915, 121, 209, 44], 'ar' => [276, 121, 234, 44]],
        'publish' => ['step' => 4, 'en' => [514, 633, 173, 44], 'ar' => [743, 635, 123, 44]],
        'profile' => ['step' => 4, 'en' => [886, 342, 124, 36], 'ar' => [397, 342, 185, 36]],
    ];

    /**
     * @return Collection<int, array{topic: string, question: string, steps: list<string>, answer: ?string, picture: ?array{step: int, src: string, width: int, height: int, alt: string, ring: string}}>
     */
    public static function items(): Collection
    {
        return collect(__('guide.sections'))
            ->flatMap(fn (array $section): array => isset($section['faq'])
                ? array_map(fn (array $item): array => [
                    'topic' => $item['topic'],
                    'question' => $item['q'],
                    'steps' => [],
                    'answer' => $item['a'],
                    'picture' => null,
                ], $section['faq'])
                : [[
                    'topic' => $section['topic'],
                    'question' => $section['question'],
                    'steps' => $section['steps'],
                    'answer' => null,
                    'picture' => self::picture($section['image'], $section['alt']),
                ]])
            ->sortBy(fn (array $item): int|false => array_search($item['topic'], self::TOPICS, true))
            ->values();
    }

    /**
     * Escaped text with file names and shortcuts (index.html, Ctrl+S) isolated left-to-right inside Arabic sentences.
     */
    public static function text(string $text): HtmlString
    {
        return new HtmlString(preg_replace(
            '/\b[\w-]+\.(?:html|css|js)\b|\bCtrl\+[A-Z]\b/',
            '<code dir="ltr" class="help-code">$0</code>',
            e($text),
        ));
    }

    /**
     * @return array{step: int, src: string, width: int, height: int, alt: string, ring: string}|null
     */
    private static function picture(string $image, string $alt): ?array
    {
        $locale = app()->getLocale();
        $file = "images/guide/{$image}-{$locale}.webp";
        $place = self::SCREENSHOTS[$image] ?? null;
        $size = $place && is_file(public_path($file)) ? getimagesize(public_path($file)) : false;

        if (! $size) {
            return null;
        }

        [$width, $height] = $size;
        [$x, $y, $ringWidth, $ringHeight] = $place[$locale];
        $percent = fn (int $part, int $whole): string => round($part / $whole * 100, 2).'%';

        return [
            'step' => $place['step'],
            'src' => asset($file),
            'width' => $width,
            'height' => $height,
            'alt' => $alt,
            'ring' => "inset-inline-start: {$percent($x, $width)}; inset-block-start: {$percent($y, $height)}; inline-size: {$percent($ringWidth, $width)}; block-size: {$percent($ringHeight, $height)}",
        ];
    }
}
