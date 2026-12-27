<?php

namespace App\Models;

use App\Support\StageNames;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Stage extends Model
{
    public const KIND_GUIDE = 'guide';

    public const KIND_BUILD = 'build';

    protected $fillable = ['template_id', 'title', 'name_en', 'name_ar', 'slug', 'kind', 'pair_id', 'order', 'description', 'is_global'];

    protected function casts(): array
    {
        return [
            'is_global' => 'boolean',
            'order' => 'integer',
            'pair_id' => 'integer',
        ];
    }

    public function template()
    {
        return $this->belongsTo(Template::class);
    }

    /**
     * For a build step: the guide step that must be completed first.
     */
    public function pair()
    {
        return $this->belongsTo(Stage::class, 'pair_id');
    }

    /**
     * For a guide step: the build step that follows it.
     */
    public function build(): HasOne
    {
        return $this->hasOne(Stage::class, 'pair_id');
    }

    /**
     * For a build step: its workspace (instructions, starter code, tabs, checks).
     * A build step without one cannot be completed.
     */
    public function buildSpec(): HasOne
    {
        return $this->hasOne(StageBuild::class);
    }

    public function scopeGuides(Builder $query): void
    {
        $query->where('kind', self::KIND_GUIDE);
    }

    public function scopeBuilds(Builder $query): void
    {
        $query->where('kind', self::KIND_BUILD);
    }

    /**
     * Roadmap order: the global Stage 0 steps first, then the template steps.
     * Stage 0 and the template both start their own numbering, so `order` alone is not unique.
     */
    public function scopeInRoadmapOrder(Builder $query): void
    {
        $query->orderByDesc('is_global')->orderBy('order')->orderBy('id');
    }

    public function isGuide(): bool
    {
        return $this->kind === self::KIND_GUIDE;
    }

    public function isBuild(): bool
    {
        return $this->kind === self::KIND_BUILD;
    }

    /**
     * The part this step belongs to, e.g. "navbar" for "navbar-guide" / "navbar-build".
     */
    public function partSlug(): string
    {
        return preg_replace('/-(guide|build)$/', '', $this->slug);
    }

    /**
     * How many learners are in the middle of this stage now: its guide or its workspace is open in one of their projects.
     */
    public function learnersWorkingOnIt(): int
    {
        return Project::query()
            ->whereHas('stageProgress', fn (Builder $steps) => $steps
                ->where('status', StageProgress::STATUS_IN_PROGRESS)
                ->whereIn('stage_id', array_filter([$this->id, $this->pair_id, $this->build?->id])))
            ->distinct()->count('user_id');
    }

    /**
     * The name in the current language: the admin's own or the original (StageNames), else the stored English title.
     */
    public function localizedTitle(): string
    {
        $locale = app()->getLocale();

        return $this->{'name_'.$locale} ?? StageNames::original($this->partSlug(), $locale) ?? $this->title;
    }

    /**
     * Stored title => title in the current language, for texts that keep only the stored one (the activity log).
     * In English the stored one is right, unless the admin wrote another name. Read once per request.
     *
     * @return array<string, string>
     */
    public static function localizedTitles(): array
    {
        $read = app(self::class.'.titles');
        $locale = app()->getLocale();

        return $read[$locale] ??= static::query()->with('template:id,name,slug')->get()
            ->filter(fn (Stage $stage): bool => $locale !== 'en' || $stage->name_en !== null)
            ->mapWithKeys(fn (Stage $stage): array => array_filter([
                $stage->title => $stage->localizedTitle(),
                // Workspace edits name the template too: "Footer (Portfolio Website)"
                "{$stage->title} ({$stage->template?->name})" => $stage->template ? $stage->localizedTitle().' ('.__('catalog.templates.'.$stage->template->slug.'.name').')' : null,
            ]))
            ->all();
    }

    public function guide()
    {
        return $this->hasOne(StageGuide::class);
    }

    public function resources()
    {
        return $this->hasMany(StageResource::class)->orderBy('sort_order');
    }
}
