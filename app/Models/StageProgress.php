<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StageProgress extends Model
{
    public const STATUS_LOCKED = 'locked';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_COMPLETED = 'completed';

    protected $fillable = [
        'project_id', 'stage_id', 'html_code', 'css_code',
        'js_code', 'tried_lessons', 'status', 'completed_at',
    ];

    protected $casts = [
        'completed_at' => 'datetime',
        'tried_lessons' => 'array',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }

    /**
     * Rows that count as one project part in progress counters:
     * the template's build steps (a part is done when its build step is done).
     */
    public function scopeCountsAsPart(Builder $query): void
    {
        $query->whereHas('stage', fn (Builder $stage) => $stage->builds()->where('is_global', false));
    }

    public function isLocked(): bool
    {
        return $this->status === self::STATUS_LOCKED;
    }

    public function isInProgress(): bool
    {
        return $this->status === self::STATUS_IN_PROGRESS;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    /**
     * @return list<int>
     */
    public function triedLessons(): array
    {
        return array_values(array_map('intval', $this->tried_lessons ?? []));
    }
}
