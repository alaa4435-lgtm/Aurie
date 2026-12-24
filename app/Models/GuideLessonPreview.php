<?php

namespace App\Models;

use Database\Factories\GuideLessonPreviewFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The preview HTML the admin gave one guide lesson (the page its CSS or JavaScript runs in); no row = the lesson's own.
 */
class GuideLessonPreview extends Model
{
    /** @use HasFactory<GuideLessonPreviewFactory> */
    use HasFactory;

    protected $fillable = ['stage_id', 'lesson_key', 'preview_html', 'updated_by'];

    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }
}
