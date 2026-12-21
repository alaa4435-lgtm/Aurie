<?php

namespace App\Models;

use Database\Factories\GuideTextOverrideFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One edited text of a guide lesson, in one language (see App\Support\GuideLessonTexts for the keys).
 */
class GuideTextOverride extends Model
{
    /** @use HasFactory<GuideTextOverrideFactory> */
    use HasFactory;

    protected $fillable = ['stage_id', 'lesson_key', 'block_key', 'field', 'locale', 'text', 'updated_by'];

    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
