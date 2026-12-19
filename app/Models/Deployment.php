<?php

namespace App\Models;

use Database\Factories\DeploymentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The published copy of a project's website. `html` is learner code: only ever send it with the
 * headers of SiteController, or in an iframe with sandbox="allow-scripts".
 */
class Deployment extends Model
{
    /** @use HasFactory<DeploymentFactory> */
    use HasFactory;

    protected $fillable = ['project_id', 'slug', 'html', 'published_at'];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * False after "Stop sharing": the address is kept for this project, but it answers 404.
     */
    public function isPublished(): bool
    {
        return $this->published_at !== null;
    }

    public function url(): string
    {
        return route('site.show', $this->slug);
    }
}
