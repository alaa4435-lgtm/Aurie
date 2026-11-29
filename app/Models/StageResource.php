<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StageResource extends Model
{
    protected $fillable = ['stage_id', 'title_en', 'title_ar', 'url', 'type', 'sort_order'];

    protected $casts = ['sort_order' => 'integer'];

    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }

    public function localizedTitle(): string
    {
        $title = $this->{'title_'.app()->getLocale()} ?? null;

        return filled($title) ? $title : $this->title_en;
    }
}
