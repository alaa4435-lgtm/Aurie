<?php

namespace App\Support;

use App\Models\StageGuide;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;

/**
 * The last screen of a guide ("Ready to build"): its title and the checklist of what the learner builds next.
 *
 * The originals are in the language files (stages.gate_headings, stages.checklist) and never change. What the admin
 * writes is in stage_guides.gate_texts, only where it differs from them:
 *   {title: {en, ar}, checklist: [{en, ar}, …]}
 */
final class GuideGateTexts
{
    public const LOCALES = ['en', 'ar'];

    public const MAX_LINES = 6;

    public const MAX_TITLE_LENGTH = 120;

    public const MAX_LINE_LENGTH = 300;

    /**
     * The admin's title in the current language; null = the original.
     */
    public static function title(?StageGuide $guide): ?string
    {
        return $guide?->gate_texts['title'][app()->getLocale()] ?? null;
    }

    /**
     * The admin's checklist in the current language; null = the original.
     *
     * @return list<string>|null
     */
    public static function checklist(?StageGuide $guide): ?array
    {
        $lines = $guide?->gate_texts['checklist'] ?? null;

        return $lines === null ? null : array_column($lines, app()->getLocale());
    }

    /**
     * The texts as learners see them without an edit, found as resources/views/learner/stage-guide/partials/gate does.
     *
     * @return array{title: array<string, string>, checklist: list<array<string, string>>}
     */
    public static function originals(StageGuide $guide): array
    {
        $stage = $guide->stage;
        $part = $stage->partSlug();
        $titleKey = $stage->is_global ? 'stages.guide_page.gate_heading_intro' : "stages.gate_headings.{$part}";
        $templateKey = "stages.checklist.{$stage->template?->slug}-{$part}";
        $listKey = match (true) {
            $stage->is_global => 'stages.checklist.intro-web-dev',
            Lang::has($templateKey) => $templateKey,
            default => "stages.checklist.{$part}",
        };
        $titles = $lists = [];

        foreach (self::LOCALES as $locale) {
            $titles[$locale] = Lang::has($titleKey, $locale)
                ? __($titleKey, [], $locale)
                : __('stages.guide_page.gate_heading', ['part' => Str::lower((string) $stage->{'title_'.$locale})], $locale);
            $lists[$locale] = Lang::has($listKey, $locale) ? __($listKey, [], $locale) : ($guide->{'requirements_'.$locale} ?? []);
        }

        return [
            'title' => $titles,
            'checklist' => array_map(fn (string $en, ?string $ar): array => ['en' => $en, 'ar' => $ar ?? ''], $lists['en'], array_slice(array_pad($lists['ar'], count($lists['en']), ''), 0, count($lists['en']))),
        ];
    }

    /**
     * The texts the editor starts from: the admin's own, else the originals.
     *
     * @return array{title: array<string, string>, checklist: list<array<string, string>>}
     */
    public static function current(StageGuide $guide): array
    {
        $originals = self::originals($guide);
        $saved = $guide->gate_texts ?? [];

        return [
            'title' => [...$originals['title'], ...($saved['title'] ?? [])],
            // MySQL gives the keys of a JSON object back in its own order
            'checklist' => array_map(fn (array $line): array => ['en' => $line['en'], 'ar' => $line['ar']], $saved['checklist'] ?? $originals['checklist']),
        ];
    }

    /**
     * What to store: only what differs from the originals; null when nothing does.
     *
     * @param  array{title: array<string, string>, checklist: list<array<string, string>>}  $sent
     * @return array<string, mixed>|null
     */
    public static function store(StageGuide $guide, array $sent): ?array
    {
        $originals = self::originals($guide);
        $texts = array_filter([
            'title' => array_diff_assoc($sent['title'], $originals['title']),
            'checklist' => $sent['checklist'] === $originals['checklist'] ? [] : $sent['checklist'],
        ]);

        return $texts === [] ? null : $texts;
    }
}
