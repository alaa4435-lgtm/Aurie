<?php

namespace App\Models;

use App\Support\SiteLanguage;
use Database\Factories\StageBuildFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The workspace of a BUILD step: instructions, starter code, editor tabs and the server-side checks.
 */
class StageBuild extends Model
{
    /** @use HasFactory<StageBuildFactory> */
    use HasFactory;

    public const MODE_DOCUMENT = 'document';

    public const MODE_FRAGMENT = 'fragment';

    /**
     * Every tab a workspace can have, in their natural order.
     */
    public const TABS = ['html', 'css', 'js'];

    protected $fillable = [
        'stage_id',
        'instructions_en', 'instructions_ar',
        'starter_html', 'starter_css', 'starter_js',
        'tabs', 'mode', 'include_in_site', 'checks', 'extras', 'added_todos',
    ];

    protected $attributes = [
        'tabs' => '["html","css","js"]',
        'mode' => self::MODE_FRAGMENT,
        'include_in_site' => true,
        'checks' => '{}',
    ];

    protected function casts(): array
    {
        return [
            'instructions_en' => 'array',
            'instructions_ar' => 'array',
            'tabs' => 'array',
            'checks' => 'array',
            'extras' => 'array',
            'added_todos' => 'array',
            'include_in_site' => 'boolean',
        ];
    }

    /**
     * The optional "make it yours" steps of one file, in the given language: shown under the to-do list,
     * never checked and never counted.
     *
     * @return list<string>
     */
    public function extrasFor(string $tab, string $locale): array
    {
        return collect($this->extras[$tab] ?? [])
            ->map(fn (mixed $extra): string => is_array($extra) ? (string) ($extra[$locale] ?? $extra['en'] ?? '') : '')
            ->filter()
            ->values()
            ->all();
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }

    /**
     * The visible tabs, in order. Unknown names are ignored.
     *
     * @return list<string>
     */
    public function visibleTabs(): array
    {
        return array_values(array_intersect($this->tabs ?? [], self::TABS));
    }

    /**
     * @return list<string>
     */
    public function instructions(?string $locale = null): array
    {
        $locale ??= app()->getLocale();

        return $this->{'instructions_'.($locale === 'ar' ? 'ar' : 'en')} ?? [];
    }

    /**
     * The starter code of one tab ('' when there is none). With a site language, a starter page's bare <html> tag
     * gets that language and direction (<html lang="ar" dir="rtl">); the stored starter itself never changes.
     */
    public function starterFor(string $tab, ?string $language = null): string
    {
        $starter = (string) $this->{'starter_'.$tab};

        return $tab === 'html' && $language !== null ? SiteLanguage::starter($starter, $language) : $starter;
    }

    /**
     * The learner's saved code; a column that is still null falls back to the starter code.
     *
     * @return array{html: string, css: string, js: string}
     */
    public function codeFor(StageProgress $progress): array
    {
        return [
            'html' => $progress->html_code ?? $this->starterFor('html', $progress->project?->site_language),
            'css' => $progress->css_code ?? $this->starterFor('css'),
            'js' => $progress->js_code ?? $this->starterFor('js'),
        ];
    }
}
