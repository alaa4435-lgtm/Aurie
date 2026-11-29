<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class Template extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'thumbnail', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function stages()
    {
        return $this->hasMany(Stage::class);
    }

    /**
     * Every step a project goes through, guide and build steps alike:
     * the global Stage 0 steps first, then the template's own steps by `order`.
     */
    public function projectStages(): Collection
    {
        return Stage::query()
            ->where(fn ($query) => $query->where('is_global', true)->orWhere('template_id', $this->id))
            ->inRoadmapOrder()
            ->get();
    }
}
