<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Project extends Model
{
    protected $fillable = ['user_id', 'template_id', 'title', 'status', 'current_stage_id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(Template::class);
    }

    public function currentStage(): BelongsTo
    {
        return $this->belongsTo(Stage::class, 'current_stage_id');
    }

    public function stageProgress(): HasMany
    {
        return $this->hasMany(StageProgress::class);
    }

    /**
     * The published website: null when it was never published (see also Deployment::isPublished()).
     */
    public function deployment(): HasOne
    {
        return $this->hasOne(Deployment::class);
    }

    /**
     * Every stage is completed, so the website can be shown as finished.
     */
    public function hasEveryStageCompleted(): bool
    {
        return $this->stageProgress()->exists()
            && $this->stageProgress()->where('status', '!=', StageProgress::STATUS_COMPLETED)->doesntExist();
    }
}
