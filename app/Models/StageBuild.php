<?php

namespace App\Models;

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
        'tabs', 'mode', 'include_in_site', 'checks',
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
            'include_in_site' => 'boolean',
        ];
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
     * The starter code of one tab ('' when there is none).
     */
    public function starterFor(string $tab): string
    {
        return (string) $this->{'starter_'.$tab};
    }

    /**
     * The learner's saved code; a column that is still null falls back to the starter code.
     *
     * @return array{html: string, css: string, js: string}
     */
    public function codeFor(StageProgress $progress): array
    {
        return [
            'html' => $progress->html_code ?? $this->starterFor('html'),
            'css' => $progress->css_code ?? $this->starterFor('css'),
            'js' => $progress->js_code ?? $this->starterFor('js'),
        ];
    }
}
